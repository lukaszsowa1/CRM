<?php
/**
 * Custom: historia statusów zapytań ofertowych (SQuoteEnquiries) z ModTrackera – dla widgetów
 * „Gantt zapytań” (QuoteEnquiriesGantt) i „Przepływ zapytań” (QuoteEnquiriesFlow).
 *
 * Źródło: vtiger_modtracker_basic + vtiger_modtracker_detail (pole squoteenquiries_status).
 * Wpis „utworzenie” (status 2) daje status początkowy; gdy go brak (rekord sprzed włączenia
 * historii), status początkowy = wartość poprzednia z pierwszej zmiany albo status bieżący.
 */
class Home_QuoteEnquiriesHistory_Model
{
	/** @var string Moduł zapytań ofertowych. */
	public const MODULE = 'SQuoteEnquiries';

	/** @var string Pole statusu. */
	public const STATUS_FIELD = 'squoteenquiries_status';

	/** @var array[] Status => [kolor, etap]; etap porządkuje kolumny (Sankey: przepływ tylko „do przodu”). */
	public const STATUSES = [
		'PLL_DRAFT' => ['color' => '#98a2b3', 'stage' => 1],
		'PLL_IN_REALIZATION' => ['color' => '#2e78c7', 'stage' => 2],
		'PLL_FOR_VERIFICATION' => ['color' => '#d98a0b', 'stage' => 3],
		'PLL_COMPLETED' => ['color' => '#12a150', 'stage' => 4],
		'PLL_CANCELLED' => ['color' => '#d92d20', 'stage' => 4],
	];

	/** @var int vtiger_modtracker_basic.status: utworzenie rekordu (ModTracker::$CREATED). */
	private const TRACK_CREATED = 2;

	/** @var string[] Statusy końcowe (zapytanie zamknięte). */
	public const CLOSED = ['PLL_COMPLETED', 'PLL_CANCELLED'];

	/**
	 * Liczba z odmianą: 1 zapytanie, 2–4 zapytania, 5+ zapytań (12–14 zapytań).
	 *
	 * @param int $count
	 *
	 * @return string
	 */
	public static function countLabel(int $count): string
	{
		if (1 === $count) {
			return '1 zapytanie';
		}
		$few = \in_array($count % 10, [2, 3, 4], true) && !\in_array($count % 100, [12, 13, 14], true);
		return $count . ($few ? ' zapytania' : ' zapytań');
	}

	/**
	 * Etykieta statusu.
	 *
	 * @param string $status
	 *
	 * @return string
	 */
	public static function label(string $status): string
	{
		return \App\Language::translate($status, self::MODULE, false, false);
	}

	/**
	 * Kolor statusu.
	 *
	 * @param string $status
	 *
	 * @return string
	 */
	public static function color(string $status): string
	{
		return self::STATUSES[$status]['color'] ?? '#98a2b3';
	}

	/**
	 * QueryGenerator zapytań z warunkami filtra (uprawnienia użytkownika do rekordów).
	 *
	 * @param int $filterId id filtra (0 = bez filtra)
	 *
	 * @return \App\QueryGenerator
	 */
	public static function getQueryGenerator(int $filterId): App\QueryGenerator
	{
		$queryGenerator = new \App\QueryGenerator(self::MODULE);
		if ($filterId) {
			$queryGenerator->initForCustomViewById($filterId);
		}
		$queryGenerator->setFields(['id', 'subject', 'squoteenquiries_no', self::STATUS_FIELD, 'assigned_user_id', 'createdtime']);
		return $queryGenerator;
	}

	/**
	 * Zmiany statusu rekordów: crmid => lista [time (Y-m-d H:i:s), from (string|null), to, created (bool)], chronologicznie.
	 *
	 * @param int[] $ids
	 *
	 * @return array
	 */
	public static function getChanges(array $ids): array
	{
		$changes = [];
		if (!$ids) {
			return $changes;
		}
		$rows = (new \App\Db\Query())
			->select(['b.crmid', 'b.changedon', 'b.status', 'd.prevalue', 'd.postvalue'])
			->from(['b' => 'vtiger_modtracker_basic'])
			->innerJoin(['d' => 'vtiger_modtracker_detail'], 'd.id = b.id')
			->where(['b.crmid' => $ids, 'd.fieldname' => self::STATUS_FIELD])
			->orderBy(['b.changedon' => SORT_ASC, 'b.id' => SORT_ASC])
			->all();
		foreach ($rows as $row) {
			$changes[(int) $row['crmid']][] = [
				'time' => $row['changedon'],
				'from' => '' === (string) $row['prevalue'] ? null : $row['prevalue'],
				'to' => (string) $row['postvalue'],
				'created' => self::TRACK_CREATED === (int) $row['status'],
			];
		}
		return $changes;
	}

	/**
	 * Odcinki statusów jednego rekordu: lista [status, start, end (Y-m-d H:i:s)] + zamknięcie [status, time] albo null.
	 *
	 * @param array  $record  wiersz z getQueryGenerator() (createdtime, status)
	 * @param array  $changes wynik getChanges() dla rekordu
	 * @param string $now     Y-m-d H:i:s
	 *
	 * @return array ['segments' => [...], 'closed' => [...]|null]
	 */
	public static function getSegments(array $record, array $changes, string $now): array
	{
		$status = null;
		$start = $record['createdtime'];
		$transitions = [];
		foreach ($changes as $change) {
			if ($change['created']) {
				$status = $change['to'];
				continue;
			}
			$transitions[] = $change;
		}
		if (null === $status) {
			$status = $transitions[0]['from'] ?? $record[self::STATUS_FIELD];
		}
		$segments = [];
		foreach ($transitions as $change) {
			if ($change['to'] === $status) {
				continue;
			}
			$time = max($change['time'], $start);
			$segments[] = ['status' => $status, 'start' => $start, 'end' => $time];
			$status = $change['to'];
			$start = $time;
		}
		$closed = null;
		if (\in_array($status, self::CLOSED, true)) {
			$closed = ['status' => $status, 'time' => $start];
		} else {
			$segments[] = ['status' => $status, 'start' => $start, 'end' => max($now, $start)];
		}
		return ['segments' => $segments, 'closed' => $closed];
	}

	/**
	 * Ścieżka statusów rekordu (bez powtórzeń z rzędu): [status początkowy, kolejne statusy...].
	 *
	 * @param array $record
	 * @param array $changes
	 *
	 * @return string[]
	 */
	public static function getPath(array $record, array $changes): array
	{
		$data = self::getSegments($record, $changes, date('Y-m-d H:i:s'));
		$path = array_column($data['segments'], 'status');
		if ($data['closed']) {
			$path[] = $data['closed']['status'];
		}
		return $path;
	}
}
