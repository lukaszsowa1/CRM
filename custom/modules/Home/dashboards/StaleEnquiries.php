<?php
/**
 * Custom: widget „Wiszące zapytania” – otwarte zapytania ofertowe, których status nie zmienił się od N dni,
 * od najstarszych. Przycisk „Przypomnij” wysyła opiekunowi powiadomienie (Home_StaleEnquiryRemind_Action).
 *
 * Konfiguracja w custom/config/dashboards.php: 'limit' (domyślnie 15), 'data' => ['days' => 7].
 * Data ostatniej zmiany statusu: historia zmian (ModTracker), a gdy jej brak – data utworzenia.
 */
class Home_StaleEnquiries_Dashboard extends Vtiger_IndexAjax_View
{
	public function process(App\Request $request)
	{
		$history = 'Home_QuoteEnquiriesHistory_Model';
		$viewer = $this->getViewer($request);
		$moduleName = $request->getModule();
		$widget = Vtiger_Widget_Model::getInstance($request->getInteger('linkid'), \App\User::getCurrentUserId());
		$params = \App\Json::decode(\App\Purifier::decodeHtml((string) $widget->get('data'))) ?: [];
		$days = max(1, (int) ($params['days'] ?? 7));
		$limit = (int) ($widget->get('limit') ?: 15);
		$rows = [];
		$total = 0;
		if (\App\Privilege::isPermitted($history::MODULE)) {
			$queryGenerator = $history::getQueryGenerator((int) $widget->get('filterid'));
			$queryGenerator->setFields(['id', 'subject', 'squoteenquiries_no', $history::STATUS_FIELD, 'assigned_user_id', 'createdtime', 'accountid']);
			$queryGenerator->addNativeCondition(['not in', 'u_yf_squoteenquiries.' . $history::STATUS_FIELD, $history::CLOSED]);
			$records = $queryGenerator->createQuery()->all();
			$changes = $history::getChanges(array_map('intval', array_column($records, 'id')));
			$now = time();
			foreach ($records as $record) {
				$id = (int) $record['id'];
				$last = $record['createdtime'];
				foreach ($changes[$id] ?? [] as $change) {
					$last = max($last, $change['time']);
				}
				$idle = (int) floor(($now - strtotime($last)) / 86400);
				if ($idle < $days) {
					continue;
				}
				$ownerId = (int) $record['assigned_user_id'];
				$rows[] = [
					'id' => $id,
					'url' => 'index.php?module=' . $history::MODULE . '&view=Detail&record=' . $id,
					'subject' => \App\Purifier::decodeHtml($record['subject']),
					'number' => $record['squoteenquiries_no'],
					'account' => $record['accountid'] ? \App\Purifier::decodeHtml((string) \App\Record::getLabel((int) $record['accountid'])) : '',
					'status' => $history::label($record[$history::STATUS_FIELD]),
					'owner' => \App\Fields\Owner::getLabel($ownerId) ?: '',
					'idle' => $idle,
					'variant' => $idle >= 4 * $days ? 'danger' : ($idle >= 2 * $days ? 'warning' : 'neutral'),
				];
			}
			usort($rows, fn ($a, $b) => $b['idle'] <=> $a['idle']);
			$total = \count($rows);
			$rows = \array_slice($rows, 0, $limit);
		}
		$viewer->assign('WIDGET', $widget);
		$viewer->assign('MODULE_NAME', $moduleName);
		$viewer->assign('SUBTITLE', 'Otwarte zapytania bez zmiany statusu od ' . $days . ' dni lub dłużej · ' . Home_QuoteEnquiriesHistory_Model::countLabel($total));
		$viewer->assign('ROWS', $rows);
		$viewer->assign('TOTAL', $total);
		$viewer->assign('CONTENTS_TPL', 'dashboards/StaleEnquiriesContents.tpl');
		$viewer->view($request->has('content') ? 'dashboards/StaleEnquiriesContents.tpl' : 'dashboards/StaleEnquiries.tpl', $moduleName);
	}
}
