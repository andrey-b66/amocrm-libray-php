<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/** @see https://www.amocrm.ru/developers/content/crm_platform/contacts-api */
class Contact
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий контактов для этого клиента.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $contacts = new \Amocrm\Repository\Contact($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Создаёт контакты через POST /api/v4/contacts, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример создания одного контакта. Данные контакта передаём внутри списка.
	 *
	 * 	$created = $contacts->create([
	 * 		[
	 * 			'first_name' => 'Иван',
	 * 			'last_name' => 'Иванов',
	 * 		],
	 * 	]);
	 * 	$createdWithPhone = $contacts->create([
	 * 		[
	 * 			'first_name' => 'Ольга',
	 * 			'custom_fields_values' => [
	 * 				[
	 * 					'field_code' => 'PHONE',
	 * 					'values' => [
	 * 						[
	 * 							'value' => '+79990000000',
	 * 							'enum_code' => 'WORK',
	 * 						],
	 * 					],
	 * 				],
	 * 			],
	 * 			'request_id' => 'contact-1',
	 * 		],
	 * 	]);
	 *
	 * name — полное имя, first_name и last_name — имя и фамилия, responsible_user_id — ответственный. Телефон
	 * и почту передавайте в custom_fields_values с field_code PHONE или EMAIL. request_id (строка) позволяет
	 * сопоставить результат с записью запроса.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	$created = [
	 * 		[
	 * 			'id' => 20,
	 * 			'request_id' => '0',
	 * 		],
	 * 	];
	 * 	$createdWithPhone = [
	 * 		[
	 * 			'id' => 21,
	 * 			'request_id' => 'contact-1',
	 * 		],
	 * 	];
	 *
	 * @param array $data Список контактов для создания.
	 *                    Телефон и почту можно передать в custom_fields_values с кодами полей PHONE и EMAIL.
	 * @return array[] Список результатов создания. В каждой записи есть ID контакта (id) и request_id из запроса.
	 *                 Если request_id не передан, amoCRM вернёт порядковый номер записи. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		// Отправляем порции и собираем результаты создания из ответов API.
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('POST', '/api/v4/contacts', $batch);

			foreach ($response['_embedded']['contacts'] ?? [] as $record) {
				$result[] = $record;
			}
		}

		return $result;
	}

	/**
	 * Получает контакт через GET /api/v4/contacts/{id}.
	 *
	 * Пример получения контакта 20 вместе с его сделками
	 *
	 *     $contact = $contacts->findById(20, 'leads');
	 *
	 * Если $with пуст, возвращаются основные данные. Для $with используйте leads, customers, catalog_elements.
	 * Связанные записи обычно находятся в _embedded.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 20,
	 * 		'first_name' => 'Иван',
	 * 		'last_name' => 'Иванов',
	 * 	]
	 *
	 * @param int $id ID контакта в amoCRM.
	 * @param string $with Дополнительные данные через запятую. Доступны leads, customers и catalog_elements.
	 * @return array Данные одного контакта, например id, first_name и last_name. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(int $id, string $with = ''): array
	{
		// Добавляем with к пути контакта, если запрошены дополнительные данные.
		$path = '/api/v4/contacts/' . $id;

		if ($with !== '') {
			$path .= '?with=' . rawurlencode($with);
		}

		return $this->client->request('GET', $path);
	}

	/**
	 * Получает контакты через GET /api/v4/contacts с filter[id], до 25 ID за запрос.
	 * Для filter[id] в аккаунте должна быть подключена API-фильтрация.
	 *
	 * Пример получения контактов 20 и 21 вместе с их сделками
	 *
	 * 	$found = $contacts->findByIds([
	 * 		20,
	 * 		21,
	 * 	], 'leads');
	 *
	 * Передавайте плоский список целых ID. Дубликаты убираются, запросы выполняются порциями по 25 ID.
	 * Поддерживаются значения $with из findById(). Для filter[id] нужна включённая API-фильтрация. Её
	 * состояние показывает account()->get('is_api_filter_enabled').
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'first_name' => 'Иван',
	 * 			'last_name' => 'Иванов',
	 * 		],
	 * 	]
	 *
	 * @param int[] $ids Список ID контактов.
	 * @param string $with Дополнительные данные через запятую, например 'leads,customers'.
	 * @return array[] Список найденных контактов без повторов, в порядке ответов amoCRM.
	 *                 Если ни один контакт не найден или список ID пустой, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 * @see https://www.amocrm.ru/developers/content/crm_platform/filters-api
	 */
	public function findByIds(array $ids, string $with = ''): array
	{
		// Убираем повторяющиеся ID перед запросами и готовим список ожидаемых контактов.
		$ids = array_unique($ids);
		$pendingIds = array_fill_keys($ids, true);
		$result = [];

		foreach (array_chunk($ids, 25) as $chunk) {
			// Добавляем with к параметрам каждой порции, если он передан.
			$params = ['filter' => ['id' => $chunk], 'limit' => count($chunk)];

			if ($with !== '') {
				$params['with'] = $with;
			}

			$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
			$response = $this->client->request('GET', '/api/v4/contacts?' . $query);

			// Собираем только запрошенные контакты в порядке, в котором их вернула amoCRM.
			foreach ($response['_embedded']['contacts'] ?? [] as $contact) {
				if (isset($pendingIds[$contact['id']])) {
					$result[] = $contact;
					unset($pendingIds[$contact['id']]);
				}
			}
		}

		return $result;
	}

	/**
	 * Получает одну страницу контактов через GET /api/v4/contacts, до 250 контактов на странице.
	 * Для параметров filter[...] в аккаунте должна быть подключена API-фильтрация.
	 *
	 * Пример поиска контактов по имени с ограничением до 25 результатов на странице
	 *
	 * 	$page = $contacts->findByFilter([
	 * 		'filter' => [
	 * 			'name' => 'Иван Иванов',
	 * 		],
	 * 		'limit' => 25,
	 * 	]);
	 *
	 * page и limit управляют страницей, query ищет по заполненным полям. В filter['id'] можно передать список ID.
	 * Значения with передаются строкой, как в findById().
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'first_name' => 'Иван',
	 * 			'last_name' => 'Иванов',
	 * 		],
	 * 	]
	 *
	 * @param array $params Параметры запроса. page задаёт номер страницы, limit — её размер.
	 *                      Для сортировки можно передать order с ключом updated_at или id и значением asc или desc.
	 * @return array[] Список контактов на запрошенной странице. Если в ответе amoCRM нет списка, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 * @see https://www.amocrm.ru/developers/content/crm_platform/filters-api
	 */
	public function findByFilter(array $params = []): array
	{
		// Собираем путь со строкой запроса из переданных параметров.
		$path = '/api/v4/contacts';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['contacts'] ?? [];
	}

	/**
	 * Обновляет контакты через PATCH /api/v4/contacts, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример изменения фамилии контакта 20
	 *
	 * 	$updated = $contacts->update([
	 * 		[
	 * 			'id' => 20,
	 * 			'last_name' => 'Петров',
	 * 		],
	 * 	]);
	 *
	 * name — полное имя, first_name и last_name — имя и фамилия, responsible_user_id — ответственный. Телефон
	 * и почту передавайте в custom_fields_values с field_code PHONE или EMAIL. Каждой записи нужен id.
	 * Передавайте только нужные изменения.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'updated_at' => 1796803200,
	 * 			'request_id' => '0',
	 * 		],
	 * 	]
	 *
	 * @param array $data Список контактов для обновления.
	 *                    Для каждого контакта передайте id и поля, которые нужно изменить.
	 * @return array[] Список результатов обновления. В каждой записи есть ID контакта (id) и время изменения
	 *                 (updated_at, Unix-время в секундах). Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(array $data): array
	{
		// Отправляем порции и собираем результаты обновления из ответов API.
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('PATCH', '/api/v4/contacts', $batch);

			foreach ($response['_embedded']['contacts'] ?? [] as $record) {
				$result[] = $record;
			}
		}

		return $result;
	}
}
