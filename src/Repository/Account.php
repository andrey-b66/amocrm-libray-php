<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/** @see https://www.amocrm.ru/developers/content/crm_platform/account-info */
class Account
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий параметров аккаунта.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $account = new \Amocrm\Repository\Account($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Получает параметры текущего аккаунта через GET /api/v4/account.
	 *
	 * Примеры получения основных данных и запроса типов задач и групп пользователей
	 *
	 * 	$info = $account->get();
	 * 	$infoWithDetails = $account->get('task_types,users_groups');
	 * 	$taskTypes = $infoWithDetails['_embedded']['task_types'] ?? [];
	 *
	 * В $with можно передать task_types (типы задач), users_groups (группы), datetime_settings (форматы и часовой пояс),
	 * is_api_filter_enabled (доступность API-фильтров), version, entity_names, drive_url, invoices_settings,
	 * amojo_id или amojo_rights. Несколько значений перечисляются через запятую.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 15,
	 * 		'subdomain' => 'mycompany',
	 * 		'current_user_id' => 12,
	 * 		'_embedded' => [
	 * 			'task_types' => [
	 * 				[
	 * 					'id' => 1,
	 * 					'name' => 'Звонок',
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param string $with Дополнительные параметры через запятую. Например, is_api_filter_enabled показывает,
	 *                     включена ли фильтрация API, а datetime_settings добавляет настройки даты и времени.
	 * @return array Данные аккаунта, например id, name, subdomain и current_user_id. Типы задач и группы пользователей
	 *               находятся в _embedded, если их запросили. При пустом ответе возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function get(string $with = ''): array
	{
		// Добавляем with к запросу, если нужны дополнительные данные аккаунта.
		$path = '/api/v4/account';

		if ($with !== '') {
			$path .= '?with=' . rawurlencode($with);
		}

		return $this->client->request('GET', $path);
	}
}
