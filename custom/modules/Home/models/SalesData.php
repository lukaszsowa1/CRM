<?php
/**
 * Custom: wspólne dane sprzedaży dla widgetów analiz (Wyniki, Analiza klientów, Moja praca).
 *
 * Zamówienia (SSingleOrders) bez anulowanych i bez dat z przyszłości, z uprawnieniami użytkownika (QueryGenerator);
 * wartość = sum_total (netto). Wynik zapamiętywany na czas jednego żądania.
 */
class Home_SalesData_Model
{
	/** @var string Moduł zamówień. */
	public const MODULE = 'SSingleOrders';

	/** @var array[] Pamięć podręczna: od => zamówienia. */
	private static $orders = [];

	/**
	 * Zamówienia od daty: lista [id, account, time (timestamp), date (Y-m-d), month (Y-m), value].
	 *
	 * @param string $from Y-m-d H:i:s (pusty = wszystkie)
	 *
	 * @return array
	 */
	public static function getOrders(string $from = ''): array
	{
		if (isset(self::$orders[$from])) {
			return self::$orders[$from];
		}
		if (!\App\Privilege::isPermitted(self::MODULE)) {
			return self::$orders[$from] = [];
		}
		$queryGenerator = new \App\QueryGenerator(self::MODULE);
		$queryGenerator->setFields(['id', 'accountid', 'sum_total', 'createdtime']);
		$query = $queryGenerator->createQuery();
		$query->andWhere(['<>', 'u_yf_ssingleorders.ssingleorders_status', 'PLL_CANCELLED'])
			->andWhere(['<=', 'vtiger_crmentity.createdtime', date('Y-m-d H:i:s')])
			->orderBy(['vtiger_crmentity.createdtime' => SORT_ASC]);
		if ($from) {
			$query->andWhere(['>=', 'vtiger_crmentity.createdtime', $from]);
		}
		$orders = [];
		foreach ($query->all() as $row) {
			$time = strtotime($row['createdtime']);
			$orders[] = [
				'id' => (int) $row['id'],
				'account' => (int) $row['accountid'],
				'time' => $time,
				'date' => date('Y-m-d', $time),
				'month' => date('Y-m', $time),
				'value' => (float) $row['sum_total'],
			];
		}
		return self::$orders[$from] = $orders;
	}

	/**
	 * Produkty w zamówieniach: order id => [product id => wartość netto].
	 *
	 * @param int[] $orderIds
	 *
	 * @return array
	 */
	public static function getOrderProducts(array $orderIds): array
	{
		$result = [];
		foreach (array_chunk($orderIds, 1000) as $chunk) {
			$rows = (new \App\Db\Query())->select(['crmid', 'name', 'net'])->from('u_yf_ssingleorders_inventory')->where(['crmid' => $chunk])->all();
			foreach ($rows as $row) {
				$result[(int) $row['crmid']][(int) $row['name']] = ($result[(int) $row['crmid']][(int) $row['name']] ?? 0) + (float) $row['net'];
			}
		}
		return $result;
	}

	/**
	 * Nazwy produktów: id => nazwa.
	 *
	 * @param int[] $ids
	 *
	 * @return string[]
	 */
	public static function getProductNames(array $ids): array
	{
		if (!$ids) {
			return [];
		}
		$names = (new \App\Db\Query())->select(['productid', 'productname'])->from('vtiger_products')->where(['productid' => $ids])->createCommand()->queryAllByGroup();
		return array_map(fn ($n) => \App\Purifier::decodeHtml($n), $names);
	}

	/**
	 * Nazwa kontrahenta.
	 *
	 * @param int $id
	 *
	 * @return string
	 */
	public static function accountName(int $id): string
	{
		return $id ? \App\Purifier::decodeHtml((string) \App\Record::getLabel($id)) : 'Bez kontrahenta';
	}

	/**
	 * Kwota: „12 345 zł”.
	 *
	 * @param float $value
	 *
	 * @return string
	 */
	public static function money(float $value): string
	{
		return number_format($value, 0, ',', ' ') . ' zł';
	}

	/**
	 * Zmiana procentowa (null, gdy brak podstawy).
	 *
	 * @param float $current
	 * @param float $previous
	 *
	 * @return float|null
	 */
	public static function change(float $current, float $previous): ?float
	{
		return $previous > 0 ? ($current - $previous) / $previous * 100 : null;
	}
}
