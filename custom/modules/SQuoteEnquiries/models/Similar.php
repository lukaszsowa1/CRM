<?php
/**
 * Custom: „Podobne zapytania z przeszłości” – panel w zakładce „Proces” otwartego zapytania ofertowego.
 *
 * Szuka 3–5 najbardziej podobnych zamkniętych zapytań (zakończonych lub anulowanych), żeby handlowiec
 * nie wyceniał od zera: przy każdym pokazuje kalkulację, cenę, wynik i czas realizacji.
 *
 * Podobieństwo (0–1) = średnia ważona cech dostępnych w bieżącym zapytaniu:
 *   text      0.50  cosinus wektorów TF-IDF (temat ×2 + opis + uwagi), prosty stemmer polski,
 *   products  0.25  udział produktów/usług bieżącego zapytania obecnych w starym (karty wymagań, kalkulacje, oferty),
 *   account   0.15  ten sam kontrahent,
 *   industry  0.10  ta sama branża kontrahenta.
 * Cecha, której bieżące zapytanie nie ma (np. brak produktów na początku procesu), nie jest liczona – wagi się normalizują.
 *
 * Wynik starego zapytania:
 *   cancelled  status „Anulowane”,
 *   won        „Zakończone” i w łańcuchu jest zamówienie (nieanulowane) lub zaakceptowana oferta,
 *   lost       „Zakończone” bez zamówienia i bez zaakceptowanej oferty (zgodnie z procesem: zamówienie tworzy się po akceptacji).
 *
 * Wszystko liczone w PHP na danych z bazy – bez zewnętrznych usług i bez zmian w schemacie.
 */
class SQuoteEnquiries_Similar_Model
{
	/** @var string Moduł. */
	public const MODULE = 'SQuoteEnquiries';

	/** @var string[] Statusy zamkniętych zapytań – tylko one mają wynik i trafiają do porównania. */
	public const CLOSED = ['PLL_COMPLETED', 'PLL_CANCELLED'];

	/** @var float[] Wagi cech. */
	public const WEIGHTS = ['text' => 0.50, 'products' => 0.25, 'account' => 0.15, 'industry' => 0.10];

	/** @var int Maksymalna liczba pokazywanych zapytań. */
	public const LIMIT = 5;

	/** @var float Minimalne podobieństwo, poniżej którego zapytanie nie jest pokazywane. */
	public const MIN_SCORE = 0.08;

	/** @var int Ile najnowszych zapytań bierze udział w porównaniu (ochrona wydajności). */
	public const CORPUS_LIMIT = 5000;

	/** @var float Maksymalny udział zapytań zawierających słowo, żeby słowo było brane pod uwagę. */
	private const MAX_DF = 0.5;

	/** @var int Od jakiej liczby zapytań stosować MAX_DF. */
	private const MAX_DF_MIN_CORPUS = 20;

	/** @var int Ile znaków opisu/uwag brać pod uwagę. */
	private const TEXT_LIMIT = 4000;

	/** @var array[] Wyniki: klucz => [etykieta, kolor tła, kolor tekstu, ikona]. */
	public const OUTCOMES = [
		'won' => ['label' => 'Wygrane', 'bg' => '#ecfdf3', 'color' => '#05603a', 'icon' => 'fas fa-trophy'],
		'lost' => ['label' => 'Przegrane', 'bg' => '#fff8eb', 'color' => '#b54708', 'icon' => 'fas fa-times-circle'],
		'cancelled' => ['label' => 'Anulowane', 'bg' => '#fef3f2', 'color' => '#b42318', 'icon' => 'fas fa-ban'],
	];

	/** @var string[] Słowa pomijane przy porównaniu tekstu. */
	private const STOPWORDS = [
		'oraz', 'albo', 'lub', 'ale', 'aby', 'żeby', 'jest', 'są', 'był', 'była', 'było', 'być', 'będzie', 'dla', 'przez', 'przy',
		'pod', 'nad', 'bez', 'od', 'do', 'na', 'w', 'we', 'z', 'ze', 'po', 'za', 'o', 'u', 'i', 'a', 'to', 'ten', 'ta', 'te', 'tym',
		'tego', 'tej', 'tych', 'który', 'która', 'które', 'których', 'jak', 'jako', 'także', 'też', 'czy', 'nie', 'tak', 'jego', 'jej',
		'ich', 'się', 'sie', 'nas', 'nam', 'wam', 'oni', 'one', 'około', 'ok', 'itp', 'itd', 'np', 'wg', 'tj', 'ws', 'r',
		'szt', 'kpl', 'zł', 'pln', 'netto', 'brutto', 'proszę', 'prosimy', 'prośba', 'zapytanie', 'zapytania', 'oferta', 'oferty',
		'ofertę', 'wycena', 'wyceny', 'wycenę', 'klient', 'klienta', 'dzień', 'dobry', 'pozdrawiam', 'the', 'and', 'for', 'with',
	];

	/** @var string[] Końcówki fleksyjne odcinane przez stemmer (najdłuższe najpierw). */
	private const SUFFIXES = [
		'owania', 'owanie', 'ami', 'ach', 'ego', 'emu', 'ych', 'ymi', 'ich', 'imi', 'owi', 'ów', 'ie', 'ia', 'iu',
		'ii', 'ej', 'ą', 'ę', 'a', 'e', 'i', 'o', 'u', 'y',
	];

	/** @var Vtiger_Record_Model */
	private $record;

	/** @var array|null Łańcuch sprzedaży wszystkich zapytań (pamięć podręczna). */
	private $chains;

	/**
	 * Konstruktor.
	 *
	 * @param Vtiger_Record_Model $record bieżące zapytanie
	 */
	public function __construct(Vtiger_Record_Model $record)
	{
		$this->record = $record;
	}

	/**
	 * Czy panel ma sens dla tego zapytania (tylko otwarte – zamknięte mają już swój wynik).
	 *
	 * @param Vtiger_Record_Model $record
	 *
	 * @return bool
	 */
	public static function isApplicable(Vtiger_Record_Model $record): bool
	{
		return !\in_array((string) $record->get('squoteenquiries_status'), self::CLOSED, true);
	}

	/**
	 * Tokeny tekstu: małe litery, bez znaczników HTML i słów pomijanych, z odciętymi końcówkami.
	 *
	 * @param string $text
	 * @param array  $surface stem => pierwsza napotkana forma słowa (do wyświetlenia „wspólnych słów”)
	 *
	 * @return string[]
	 */
	public static function tokenize(string $text, array &$surface = []): array
	{
		$text = mb_strtolower(strip_tags(\App\Purifier::decodeHtml($text)));
		preg_match_all('/[\p{L}\p{N}]+/u', $text, $matches);
		$tokens = [];
		foreach ($matches[0] as $word) {
			if (mb_strlen($word) < 3 || is_numeric($word) || \in_array($word, self::STOPWORDS, true)) {
				continue;
			}
			$stem = self::stem($word);
			$surface[$stem] = $surface[$stem] ?? $word;
			$tokens[] = $stem;
		}
		return $tokens;
	}

	/**
	 * Prosty stemmer polski: odcina jedną końcówkę fleksyjną, jeśli zostaje co najmniej 4 znaki
	 * (regałów/regały → regał, oświetlenia/oświetlenie → oświetlen, kontroli/kontrola → kontrol).
	 *
	 * @param string $word
	 *
	 * @return string
	 */
	public static function stem(string $word): string
	{
		$length = mb_strlen($word);
		foreach (self::SUFFIXES as $suffix) {
			$suffixLength = mb_strlen($suffix);
			if ($length - $suffixLength >= 4 && mb_substr($word, -$suffixLength) === $suffix) {
				return mb_substr($word, 0, $length - $suffixLength);
			}
		}
		return $word;
	}

	/**
	 * Zapytania biorące udział w porównaniu (bieżące + najnowsze pozostałe): id => wiersz.
	 *
	 * @return array
	 */
	private function getCorpus(): array
	{
		$rows = (new \App\Db\Query())
			->select([
				'id' => 'q.squoteenquiriesid', 'q.subject', 'q.squoteenquiries_no', 'q.category', 'q.accountid', 'q.squoteenquiries_status',
				'description' => new \yii\db\Expression('LEFT(e.description, ' . self::TEXT_LIMIT . ')'),
				'attention' => new \yii\db\Expression('LEFT(e.attention, ' . self::TEXT_LIMIT . ')'),
				'e.createdtime', 'e.modifiedtime', 'a.industry',
			])
			->from(['q' => 'u_yf_squoteenquiries'])
			->innerJoin(['e' => 'vtiger_crmentity'], 'e.crmid = q.squoteenquiriesid AND e.deleted = 0')
			->leftJoin(['a' => 'vtiger_account'], 'a.accountid = q.accountid')
			->orderBy(['e.createdtime' => SORT_DESC])
			->limit(self::CORPUS_LIMIT)
			->all();
		$corpus = [];
		foreach ($rows as $row) {
			$corpus[(int) $row['id']] = $row;
		}
		$id = $this->record->getId();
		if (!isset($corpus[$id])) {
			// Bieżące zapytanie zawsze w korpusie – z aktualnymi wartościami rekordu.
			$corpus[$id] = [
				'id' => $id, 'subject' => $this->record->get('subject'), 'squoteenquiries_no' => $this->record->get('squoteenquiries_no'),
				'category' => $this->record->get('category'), 'accountid' => $this->record->get('accountid'),
				'squoteenquiries_status' => $this->record->get('squoteenquiries_status'),
				'description' => mb_substr((string) $this->record->get('description'), 0, self::TEXT_LIMIT),
				'attention' => mb_substr((string) $this->record->get('attention'), 0, self::TEXT_LIMIT),
				'createdtime' => $this->record->get('createdtime'), 'modifiedtime' => $this->record->get('modifiedtime'),
				'industry' => (new \App\Db\Query())->select(['industry'])->from('vtiger_account')->where(['accountid' => (int) $this->record->get('accountid')])->scalar(),
			];
		}
		return $corpus;
	}

	/**
	 * Łańcuch sprzedaży wszystkich zapytań jednym zestawem zapytań SQL:
	 * enquiryId => [calculations => [...], quotes => [...], orders => [...], products => [productId => true]].
	 *
	 * @return array
	 */
	private function getChains(): array
	{
		if (null !== $this->chains) {
			return $this->chains;
		}
		$alive = fn (string $table, string $idColumn, array $columns) => (new \App\Db\Query())
			->select(array_merge(['id' => "t.$idColumn"], $columns))
			->from(['t' => $table])
			->innerJoin(['e' => 'vtiger_crmentity'], "e.crmid = t.$idColumn AND e.deleted = 0");
		$cardToEnquiry = $alive('u_yf_srequirementscards', 'srequirementscardsid', ['parent' => 't.quoteenquiryid'])
			->where(['>', 't.quoteenquiryid', 0])->createCommand()->queryAll(\PDO::FETCH_KEY_PAIR);
		$calcRows = $cardToEnquiry ? $alive('u_yf_scalculations', 'scalculationsid', ['parent' => 't.srequirementscardsid', 't.scalculations_no', 't.subject', 't.sum_total', 't.sum_margin', 't.sum_marginp', 't.scalculations_status', 'e.createdtime'])
			->where(['t.srequirementscardsid' => array_keys($cardToEnquiry)])->all() : [];
		$calcToEnquiry = $quoteToEnquiry = $quoteToCalc = [];
		$chains = [];
		foreach ($calcRows as $row) {
			$enquiryId = (int) $cardToEnquiry[$row['parent']];
			$calcToEnquiry[$row['id']] = $enquiryId;
			$chains[$enquiryId]['calculations'][(int) $row['id']] = $row;
		}
		$quoteRows = $calcToEnquiry ? $alive('u_yf_squotes', 'squotesid', ['parent' => 't.scalculationsid', 't.squotes_no', 't.subject', 't.sum_gross', 't.squotes_status', 'e.createdtime'])
			->where(['t.scalculationsid' => array_keys($calcToEnquiry)])->all() : [];
		foreach ($quoteRows as $row) {
			$enquiryId = $calcToEnquiry[$row['parent']];
			$quoteToEnquiry[$row['id']] = $enquiryId;
			$chains[$enquiryId]['quotes'][(int) $row['id']] = $row;
		}
		$orderRows = $quoteToEnquiry ? $alive('u_yf_ssingleorders', 'ssingleordersid', ['parent' => 't.squotesid', 't.sum_gross', 't.ssingleorders_status'])
			->where(['t.squotesid' => array_keys($quoteToEnquiry)])->all() : [];
		foreach ($orderRows as $row) {
			$chains[$quoteToEnquiry[$row['parent']]]['orders'][(int) $row['id']] = $row;
		}
		// Produkty i usługi z pozycji kart wymagań, kalkulacji i ofert.
		foreach ([
			['u_yf_srequirementscards_inventory', $cardToEnquiry],
			['u_yf_scalculations_inventory', $calcToEnquiry],
			['u_yf_squotes_inventory', $quoteToEnquiry],
		] as [$table, $map]) {
			if (!$map) {
				continue;
			}
			$rows = (new \App\Db\Query())->select(['crmid', 'name'])->from($table)->where(['crmid' => array_keys($map)])->andWhere(['>', 'name', 0])->all();
			foreach ($rows as $row) {
				$chains[(int) $map[$row['crmid']]]['products'][(int) $row['name']] = true;
			}
		}
		return $this->chains = $chains;
	}

	/**
	 * Wektor TF-IDF (znormalizowany) dla każdego dokumentu korpusu.
	 *
	 * @param array $corpus
	 * @param array $surfaces id => [stem => słowo]
	 *
	 * @return array id => [stem => waga]
	 */
	private function getVectors(array $corpus, array &$surfaces): array
	{
		$termFreq = $docFreq = [];
		foreach ($corpus as $id => $row) {
			$surface = [];
			$tokens = array_merge(
				self::tokenize((string) $row['subject'], $surface),
				self::tokenize((string) $row['subject']),
				self::tokenize((string) $row['description'], $surface),
				self::tokenize((string) $row['attention'], $surface)
			);
			$surfaces[$id] = $surface;
			$termFreq[$id] = array_count_values($tokens);
			foreach ($termFreq[$id] as $term => $count) {
				$docFreq[$term] = ($docFreq[$term] ?? 0) + 1;
			}
		}
		$total = \count($corpus);
		// Słowa z ponad połowy zapytań (formułki, szablony e-maili) nic nie mówią o podobieństwie – pomijane (przy większym korpusie).
		$maxDocFreq = $total >= self::MAX_DF_MIN_CORPUS ? $total * self::MAX_DF : PHP_INT_MAX;
		$vectors = [];
		foreach ($termFreq as $id => $terms) {
			$vector = [];
			$norm = 0.0;
			foreach ($terms as $term => $count) {
				if ($docFreq[$term] > $maxDocFreq) {
					continue;
				}
				// IDF bez „+1”: słowo obecne prawie we wszystkich zapytaniach (formułki, szablony) waży ~0.
				$weight = (1 + log($count)) * log(($total + 1) / $docFreq[$term]);
				$vector[$term] = $weight;
				$norm += $weight * $weight;
			}
			if ($norm > 0) {
				$norm = sqrt($norm);
				foreach ($vector as $term => $weight) {
					$vector[$term] = $weight / $norm;
				}
			}
			$vectors[$id] = $vector;
		}
		return $vectors;
	}

	/**
	 * Podobne zamknięte zapytania (z uprawnieniami), najbardziej podobne najpierw.
	 *
	 * @param int $limit
	 *
	 * @return array lista elementów do widoku
	 */
	public function getSimilar(int $limit = self::LIMIT): array
	{
		$currentId = $this->record->getId();
		$corpus = $this->getCorpus();
		$surfaces = [];
		$vectors = $this->getVectors($corpus, $surfaces);
		$chains = $this->getChains();
		$current = $corpus[$currentId];
		$currentVector = $vectors[$currentId];
		$currentProducts = $chains[$currentId]['products'] ?? [];
		$currentAccount = (int) $current['accountid'];
		$currentIndustry = (string) $current['industry'];

		$weights = self::WEIGHTS;
		if (!$currentVector) {
			unset($weights['text']);
		}
		if (!$currentProducts) {
			unset($weights['products']);
		}
		if (!$currentAccount) {
			unset($weights['account']);
		}
		if ('' === $currentIndustry) {
			unset($weights['industry']);
		}
		$weightSum = array_sum($weights);
		if ($weightSum <= 0) {
			return [];
		}

		$scores = [];
		foreach ($corpus as $id => $row) {
			if ($id === $currentId || !\in_array($row['squoteenquiries_status'], self::CLOSED, true)) {
				continue;
			}
			$features = ['text' => 0.0, 'products' => 0.0, 'account' => 0.0, 'industry' => 0.0];
			$commonTerms = [];
			if (isset($weights['text'])) {
				foreach ($currentVector as $term => $weight) {
					if (isset($vectors[$id][$term])) {
						$product = $weight * $vectors[$id][$term];
						$features['text'] += $product;
						$commonTerms[$term] = $product;
					}
				}
			}
			$commonProducts = [];
			if (isset($weights['products'])) {
				$commonProducts = array_keys(array_intersect_key($currentProducts, $chains[$id]['products'] ?? []));
				$features['products'] = \count($commonProducts) / \count($currentProducts);
			}
			if (isset($weights['account'])) {
				$features['account'] = $currentAccount === (int) $row['accountid'] ? 1.0 : 0.0;
			}
			if (isset($weights['industry'])) {
				$features['industry'] = $currentIndustry === (string) $row['industry'] ? 1.0 : 0.0;
			}
			$score = 0.0;
			foreach ($weights as $key => $weight) {
				$score += $weight * $features[$key];
			}
			$score /= $weightSum;
			// Sama branża to za mało, żeby nazwać zapytanie podobnym.
			if ($score < self::MIN_SCORE || ($features['text'] <= 0 && $features['products'] <= 0 && $features['account'] <= 0)) {
				continue;
			}
			arsort($commonTerms);
			$scores[$id] = [
				'score' => $score,
				'features' => $features,
				'terms' => \array_slice(array_keys($commonTerms), 0, 4),
				'products' => $commonProducts,
			];
		}
		uasort($scores, fn ($a, $b) => $b['score'] <=> $a['score']);

		$result = [];
		foreach ($scores as $id => $match) {
			if (!\App\Privilege::isPermitted(self::MODULE, 'DetailView', $id)) {
				continue;
			}
			$result[$id] = $match;
			if (\count($result) >= $limit) {
				break;
			}
		}
		if (!$result) {
			return [];
		}
		$closedTimes = $this->getClosedTimes(array_intersect_key($corpus, $result));
		$view = [];
		foreach ($result as $id => $match) {
			$view[] = $this->getItemView($corpus[$id], $match, $chains[$id] ?? [], $surfaces[$id] ?? [], $closedTimes[$id] ?? null);
		}
		return $view;
	}

	/**
	 * Moment zamknięcia zapytań wg historii statusów (ModTracker), id => datetime.
	 *
	 * @param array $rows id => wiersz korpusu
	 *
	 * @return array
	 */
	private function getClosedTimes(array $rows): array
	{
		$changes = Home_QuoteEnquiriesHistory_Model::getChanges(array_keys($rows));
		$now = date('Y-m-d H:i:s');
		$times = [];
		foreach ($rows as $id => $row) {
			$data = Home_QuoteEnquiriesHistory_Model::getSegments([
				'createdtime' => $row['createdtime'],
				Home_QuoteEnquiriesHistory_Model::STATUS_FIELD => (string) $row['squoteenquiries_status'],
			], $changes[$id] ?? [], $now);
			$times[$id] = $data['closed']['time'] ?? $row['modifiedtime'];
		}
		return $times;
	}

	/**
	 * Wynik zamkniętego zapytania: won / lost / cancelled.
	 *
	 * @param string $status
	 * @param array  $chain
	 *
	 * @return string
	 */
	public static function getOutcome(string $status, array $chain): string
	{
		if ('PLL_CANCELLED' === $status) {
			return 'cancelled';
		}
		foreach ($chain['orders'] ?? [] as $order) {
			if ('PLL_CANCELLED' !== $order['ssingleorders_status']) {
				return 'won';
			}
		}
		foreach ($chain['quotes'] ?? [] as $quote) {
			if ('PLL_ACCEPTED' === $quote['squotes_status']) {
				return 'won';
			}
		}
		return 'lost';
	}

	/**
	 * Kwota do wyświetlenia.
	 *
	 * @param mixed $value
	 *
	 * @return string
	 */
	private function money($value): string
	{
		$currency = \App\Fields\Currency::getDefault();
		return trim(\App\Fields\Double::formatToDisplay((string) round((float) $value), \App\Fields\Double::FORMAT_ROUND | \App\Fields\Double::FORMAT_TRUNCATE_TRAILING_ZEROS) . ' ' . ($currency['currency_symbol'] ?? ''));
	}

	/**
	 * Element listy dla widoku.
	 *
	 * @param array       $row
	 * @param array       $match
	 * @param array       $chain
	 * @param array       $surface
	 * @param string|null $closedTime
	 *
	 * @return array
	 */
	private function getItemView(array $row, array $match, array $chain, array $surface, ?string $closedTime): array
	{
		$id = (int) $row['id'];
		$outcome = self::getOutcome((string) $row['squoteenquiries_status'], $chain);

		// Oferta: zaakceptowana, a jeśli brak – najnowsza; kalkulacja: ta, z której powstała oferta, a jeśli brak – najnowsza.
		$quote = null;
		foreach ($chain['quotes'] ?? [] as $candidate) {
			if (!$quote || 'PLL_ACCEPTED' === $candidate['squotes_status'] || ('PLL_ACCEPTED' !== $quote['squotes_status'] && $candidate['createdtime'] > $quote['createdtime'])) {
				$quote = $candidate;
			}
		}
		$calculation = null;
		if ($quote && isset($chain['calculations'][(int) $quote['parent']])) {
			$calculation = $chain['calculations'][(int) $quote['parent']];
		}
		foreach ($calculation ? [] : ($chain['calculations'] ?? []) as $candidate) {
			if (!$calculation || $candidate['createdtime'] > $calculation['createdtime']) {
				$calculation = $candidate;
			}
		}

		$calculationView = null;
		if ($calculation && \App\Privilege::isPermitted('SCalculations', 'DetailView', (int) $calculation['id'])) {
			$calculationId = (int) $calculation['id'];
			$calculationView = [
				'id' => $calculationId,
				'label' => SQuoteEnquiries_Process_Model::text(\App\Record::getLabel($calculationId)) ?: ('#' . $calculationId),
				'url' => 'index.php?module=SCalculations&view=Detail&record=' . $calculationId,
				'total' => null !== $calculation['sum_total'] && '' !== (string) $calculation['sum_total'] ? $this->money($calculation['sum_total']) : '',
				'margin' => null !== $calculation['sum_marginp'] && '' !== (string) $calculation['sum_marginp'] ? \App\Fields\Double::formatToDisplay((string) $calculation['sum_marginp'], \App\Fields\Double::FORMAT_ROUND | \App\Fields\Double::FORMAT_TRUNCATE_TRAILING_ZEROS) . '%' : '',
				'copyUrl' => $this->getCopyCalculationUrl($calculationId),
			];
		}

		// Cena: oferta → zamówienie → kalkulacja.
		$price = '';
		$priceSource = '';
		if ($quote && \App\Privilege::isPermitted('SQuotes', 'DetailView', (int) $quote['id']) && (float) $quote['sum_gross']) {
			$price = $this->money($quote['sum_gross']);
			$priceSource = 'PLL_ACCEPTED' === $quote['squotes_status'] ? 'oferta zaakceptowana' : 'oferta (brutto)';
		} else {
			foreach ($chain['orders'] ?? [] as $order) {
				if ((float) $order['sum_gross'] && \App\Privilege::isPermitted('SSingleOrders', 'DetailView', (int) $order['id'])) {
					$price = $this->money($order['sum_gross']);
					$priceSource = 'zamówienie (brutto)';
					break;
				}
			}
			if ('' === $price && $calculationView && $calculationView['total']) {
				$price = $calculationView['total'];
				$priceSource = 'z kalkulacji (netto)';
			}
		}

		// Dlaczego podobne.
		$reasons = [];
		if ($match['features']['account'] > 0) {
			$reasons[] = ['icon' => 'fas fa-building', 'text' => 'ten sam kontrahent'];
		} elseif ($match['features']['industry'] > 0) {
			$reasons[] = ['icon' => 'fas fa-industry', 'text' => 'ta sama branża'];
		}
		if ($match['products']) {
			$names = array_map(fn ($productId) => SQuoteEnquiries_Process_Model::text(\App\Record::getLabel($productId)), \array_slice($match['products'], 0, 3));
			$reasons[] = ['icon' => 'fas fa-box', 'text' => 'wspólne pozycje: ' . implode(', ', array_filter($names))];
		}
		if ($match['terms']) {
			$reasons[] = ['icon' => 'fas fa-quote-right', 'text' => implode(', ', array_map(fn ($term) => $surface[$term] ?? $term, $match['terms']))];
		}

		$accountId = (int) $row['accountid'];
		$seconds = $closedTime ? max(60, strtotime($closedTime) - strtotime($row['createdtime'])) : 0;
		$process = new SQuoteEnquiries_Process_Model($this->record);
		return [
			'id' => $id,
			'url' => 'index.php?module=' . self::MODULE . '&view=Detail&record=' . $id,
			'number' => SQuoteEnquiries_Process_Model::text($row['squoteenquiries_no']),
			'subject' => SQuoteEnquiries_Process_Model::text($row['subject']) ?: ('#' . $id),
			'account' => $accountId && \App\Record::isExists($accountId) ? SQuoteEnquiries_Process_Model::text(\App\Record::getLabel($accountId)) : '',
			'createdDate' => \App\Fields\Date::formatToDisplay(substr((string) $row['createdtime'], 0, 10)),
			'score' => (int) round($match['score'] * 100),
			'outcome' => $outcome,
			'outcomeView' => self::OUTCOMES[$outcome],
			'calculation' => $calculationView,
			'price' => $price,
			'priceSource' => $priceSource,
			'duration' => $seconds ? $process->formatDuration($seconds) : '',
			'reasons' => $reasons,
		];
	}

	/**
	 * Link „kopiuj kalkulację”: duplikat starej kalkulacji podpięty od razu pod najnowszą kartę wymagań bieżącego zapytania.
	 * Null, gdy bieżące zapytanie nie ma jeszcze karty wymagań, jest zablokowane albo brak uprawnień.
	 *
	 * @param int $calculationId
	 *
	 * @return string|null
	 */
	private function getCopyCalculationUrl(int $calculationId): ?string
	{
		if ($this->record->isLockByFields() || !\App\Privilege::isPermitted('SCalculations', 'CreateView') || !\App\Privilege::isPermitted('SCalculations', 'DuplicateRecord')) {
			return null;
		}
		$cards = (new SQuoteEnquiries_Process_Model($this->record))->getChain()['requirements'] ?? [];
		if (!$cards) {
			return null;
		}
		$cardId = $cards[0]['id'];
		return 'index.php?module=SCalculations&view=Edit&record=' . $calculationId . '&isDuplicate=true&srequirementscardsid=' . $cardId
			. '&sourceModule=SRequirementsCards&sourceRecord=' . $cardId . '&relationOperation=true';
	}
}
