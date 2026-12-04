<?php
/**
 * Custom: widget „Mój dzień” – dla zalogowanego użytkownika: zadania i spotkania po terminie, na dziś
 * i na najbliższe dni (Kalendarz) oraz jego otwarte zapytania ofertowe. Przycisk ✓ oznacza wykonanie
 * (Calendar SaveAjax, z kontrolą uprawnień).
 *
 * Konfiguracja w custom/config/dashboards.php: 'data' => ['upcomingDays' => 3, 'enquiries' => 5].
 */
class Home_MyDay_Dashboard extends Vtiger_IndexAjax_View
{
	/** @var string[] Statusy zamknięte w Kalendarzu. */
	private const DONE = ['PLL_COMPLETED', 'PLL_CANCELLED'];

	/** @var string[] Typ aktywności => ikona. */
	private const ICONS = ['Call' => 'ti ti-phone', 'Meeting' => 'ti ti-users', 'Task' => 'ti ti-checkbox'];

	/**
	 * Aktywności użytkownika do daty (bez zamkniętych): [overdue, today, upcoming].
	 *
	 * @param int    $userId
	 * @param string $until  Y-m-d
	 *
	 * @return array
	 */
	public function getActivities(int $userId, string $until): array
	{
		$sections = ['overdue' => [], 'today' => [], 'upcoming' => []];
		if (!\App\Privilege::isPermitted('Calendar')) {
			return $sections;
		}
		$queryGenerator = new \App\QueryGenerator('Calendar');
		$queryGenerator->setFields(['id', 'subject', 'activitytype', 'date_start', 'time_start', 'activitystatus', 'link']);
		$queryGenerator->addNativeCondition(['vtiger_crmentity.smownerid' => $userId]);
		$queryGenerator->addNativeCondition(['not in', 'vtiger_activity.status', self::DONE]);
		$queryGenerator->addNativeCondition(['<=', 'vtiger_activity.date_start', $until]);
		$query = $queryGenerator->createQuery()->orderBy(['vtiger_activity.date_start' => SORT_ASC, 'vtiger_activity.time_start' => SORT_ASC])->limit(50);
		$today = date('Y-m-d');
		$canEdit = ($field = Vtiger_Module_Model::getInstance('Calendar')->getFieldByName('activitystatus')) && $field->isEditable();
		foreach ($query->all() as $row) {
			$id = (int) $row['id'];
			$date = $row['date_start'];
			$section = $date < $today ? 'overdue' : ($date === $today ? 'today' : 'upcoming');
			$sections[$section][] = [
				'id' => $id,
				'url' => 'index.php?module=Calendar&view=Detail&record=' . $id,
				'subject' => \App\Purifier::decodeHtml($row['subject']),
				'icon' => self::ICONS[$row['activitytype']] ?? 'ti ti-calendar-event',
				'type' => \App\Language::translate($row['activitytype'], 'Calendar', false, false),
				'when' => ('today' === $section ? '' : \App\Fields\Date::formatToDisplay($date) . ' ') . substr((string) $row['time_start'], 0, 5),
				'daysLate' => 'overdue' === $section ? (int) ((strtotime($today) - strtotime($date)) / 86400) : 0,
				'related' => $row['link'] ? \App\Purifier::decodeHtml((string) \App\Record::getLabel((int) $row['link'])) : '',
				'canComplete' => $canEdit && \App\Privilege::isPermitted('Calendar', 'EditView', $id),
			];
		}
		return $sections;
	}

	/**
	 * Otwarte zapytania użytkownika (najdłużej bez zmian na górze) i ich liczba.
	 *
	 * @param int $userId
	 * @param int $limit
	 *
	 * @return array [lista, liczba]
	 */
	public function getEnquiries(int $userId, int $limit): array
	{
		$history = 'Home_QuoteEnquiriesHistory_Model';
		if (!\App\Privilege::isPermitted($history::MODULE)) {
			return [[], 0];
		}
		$queryGenerator = $history::getQueryGenerator(0);
		$queryGenerator->addNativeCondition(['vtiger_crmentity.smownerid' => $userId]);
		$queryGenerator->addNativeCondition(['not in', 'u_yf_squoteenquiries.' . $history::STATUS_FIELD, $history::CLOSED]);
		$total = (int) $queryGenerator->createQuery()->count();
		$rows = $queryGenerator->createQuery()->orderBy(['vtiger_crmentity.modifiedtime' => SORT_ASC])->limit($limit)->all();
		$list = [];
		foreach ($rows as $row) {
			$list[] = [
				'url' => 'index.php?module=' . $history::MODULE . '&view=Detail&record=' . (int) $row['id'],
				'subject' => \App\Purifier::decodeHtml($row['subject']),
				'number' => $row['squoteenquiries_no'],
				'status' => $history::label($row[$history::STATUS_FIELD]),
			];
		}
		return [$list, $total];
	}

	public function process(App\Request $request)
	{
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$params = \App\Json::decode(\App\Purifier::decodeHtml((string) $widget->get('data'))) ?: [];
		$userId = \App\User::getCurrentUserId();
		$sections = $this->getActivities($userId, date('Y-m-d', strtotime('+' . (int) ($params['upcomingDays'] ?? 3) . ' days')));
		[$enquiries, $enquiriesTotal] = $this->getEnquiries($userId, (int) ($params['enquiries'] ?? 5));
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', \App\Fields\Date::formatToDisplay(date('Y-m-d')) . ' · po terminie: ' . \count($sections['overdue']) . ' · dziś: ' . \count($sections['today']) . ' · otwarte zapytania: ' . $enquiriesTotal);
		$viewer->assign('SECTIONS', $sections);
		$viewer->assign('ENQUIRIES', $enquiries);
		$viewer->assign('ENQUIRIES_TOTAL', $enquiriesTotal);
		$viewer->assign('CONTENTS_TPL', 'dashboards/MyDayContents.tpl');
		$viewer->view($request->has('content') ? 'dashboards/MyDayContents.tpl' : 'dashboards/MyDay.tpl', $moduleName);
	}
}
