<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/** @see https://www.amocrm.ru/developers/content/crm_platform/customers-api */
class Customer
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий покупателей для этого клиента.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $customers = new \Amocrm\Repository\Customer($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Создаёт покупателей через POST /api/v4/customers, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример добавления одного покупателя в режиме сегментации
	 *
	 * 	$created = $customers->create([
	 * 		[
	 * 			'name' => 'Покупатель',
	 * 		],
	 * 	]);
	 *
	 * Пример записи для режима периодических покупок
	 *
	 * 	$periodic = $customers->create([
	 * 		[
	 * 			'name' => 'Повторный покупатель',
	 * 			'next_date' => time() + 86400,
	 * 			'next_price' => 5000,
	 * 			'request_id' => 'customer-2',
	 * 		],
	 * 	]);
	 *
	 * name — название, next_date — дата следующей покупки в Unix Timestamp, next_price — ожидаемая сумма,
	 * responsible_user_id — ответственный, status_id — статус покупателя. Дополнительные поля передаются в
	 * custom_fields_values. request_id (строка) позволяет сопоставить результат с записью запроса.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	$created = [
	 * 		[
	 * 			'id' => 30,
	 * 			'request_id' => '0',
	 * 		],
	 * 	];
	 * 	$periodic = [
	 * 		[
	 * 			'id' => 31,
	 * 			'request_id' => 'customer-2',
	 * 		],
	 * 	];
	 *
	 * @param array $data Список покупателей для создания.
	 *                    Передайте name. В режиме периодичности также укажите next_date (Unix-время следующей покупки).
	 * @return array[] Список результатов создания. В каждой записи есть ID покупателя (id) и request_id из запроса.
	 *                 Если request_id не передан, amoCRM вернёт порядковый номер записи. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		// Отправляем порции и собираем результаты создания из ответов API.
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('POST', '/api/v4/customers', $batch);

			foreach ($response['_embedded']['customers'] ?? [] as $record) {
				$result[] = $record;
			}
		}

		return $result;
	}

	/**
	 * Получает покупателя через GET /api/v4/customers/{id}.
	 *
	 * Пример получения покупателя 30 вместе с его контактами и компаниями
	 *
	 *     $customer = $customers->findById(30, 'contacts,companies');
	 *
	 * Если $with пуст, возвращаются основные данные. Для $with используйте contacts, companies,
	 * catalog_elements. Связанные записи обычно находятся в _embedded.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 30,
	 * 		'name' => 'Покупатель',
	 * 		'next_date' => 1796803200,
	 * 	]
	 *
	 * @param int $id ID покупателя в amoCRM.
	 * @param string $with Дополнительные данные через запятую. Доступны contacts, companies и catalog_elements.
	 * @return array Данные одного покупателя, например id, name и next_date. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(int $id, string $with = ''): array
	{
		// Добавляем with к пути покупателя, если запрошены дополнительные данные.
		$path = '/api/v4/customers/' . $id;

		if ($with !== '') {
			$path .= '?with=' . rawurlencode($with);
		}

		return $this->client->request('GET', $path);
	}

	/**
	 * Получает покупателей через GET /api/v4/customers с filter[id], до 25 ID за запрос.
	 * Для filter[id] в аккаунте должна быть подключена API-фильтрация.
	 *
	 * Пример получения покупателей 30 и 31 вместе с их контактами
	 *
	 * 	$found = $customers->findByIds([
	 * 		30,
	 * 		31,
	 * 	], 'contacts');
	 *
	 * Передавайте плоский список целых ID. Дубликаты убираются, запросы выполняются порциями по 25 ID.
	 * Поддерживаются значения $with из findById(). Для filter[id] нужна включённая API-фильтрация. Её
	 * состояние показывает account()->get('is_api_filter_enabled').
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 30,
	 * 			'name' => 'Покупатель',
	 * 			'next_date' => 1796803200,
	 * 		],
	 * 	]
	 *
	 * @param int[] $ids Список ID покупателей.
	 * @param string $with Дополнительные данные через запятую, например 'contacts,companies'.
	 * @return array[] Список найденных покупателей без повторов, в порядке ответов amoCRM.
	 *                 Если ни один покупатель не найден или список ID пустой, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 * @see https://www.amocrm.ru/developers/content/crm_platform/filters-api
	 */
	public function findByIds(array $ids, string $with = ''): array
	{
		// Убираем повторяющиеся ID перед запросами и готовим список ожидаемых покупателей.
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
			$response = $this->client->request('GET', '/api/v4/customers?' . $query);

			// Собираем только запрошенных покупателей в порядке, в котором их вернула amoCRM.
			foreach ($response['_embedded']['customers'] ?? [] as $customer) {
				if (isset($pendingIds[$customer['id']])) {
					$result[] = $customer;
					unset($pendingIds[$customer['id']]);
				}
			}
		}

		return $result;
	}

	/**
	 * Получает одну страницу покупателей через GET /api/v4/customers, до 250 покупателей на странице.
	 * Для параметров filter[...] в аккаунте должна быть подключена API-фильтрация.
	 *
	 * Пример получения первой страницы покупателей вместе с их контактами
	 *
	 * 	$page = $customers->findByFilter([
	 * 		'page' => 1,
	 * 		'limit' => 25,
	 * 		'with' => 'contacts',
	 * 	]);
	 *
	 * page и limit управляют страницей, query ищет по заполненным полям. В filter['id'] можно передать список ID.
	 * Значения with передаются строкой, как в findById().
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 30,
	 * 			'name' => 'Покупатель',
	 * 			'next_date' => 1796803200,
	 * 		],
	 * 	]
	 *
	 * @param array $params Параметры запроса. page задаёт номер страницы, limit — её размер.
	 *                      Можно передать query для поиска, filter для фильтрации и with для дополнительных данных.
	 * @return array[] Список покупателей на запрошенной странице. Если в ответе amoCRM нет списка, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 * @see https://www.amocrm.ru/developers/content/crm_platform/filters-api
	 */
	public function findByFilter(array $params = []): array
	{
		// Собираем путь со строкой запроса из переданных параметров.
		$path = '/api/v4/customers';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['customers'] ?? [];
	}

	/**
	 * Обновляет покупателей через PATCH /api/v4/customers, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример изменения названия покупателя 30
	 *
	 * 	$updated = $customers->update([
	 * 		[
	 * 			'id' => 30,
	 * 			'name' => 'Новое название',
	 * 		],
	 * 	]);
	 *
	 * name — название, next_date — дата следующей покупки в Unix Timestamp, next_price — ожидаемая сумма,
	 * responsible_user_id — ответственный, status_id — статус покупателя. Дополнительные поля передаются в
	 * custom_fields_values. Каждой записи нужен id. Передавайте только нужные изменения.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 30,
	 * 			'updated_at' => 1796803200,
	 * 			'request_id' => '0',
	 * 		],
	 * 	]
	 *
	 * @param array $data Список покупателей для обновления.
	 *                    Для каждого покупателя передайте id и поля, которые нужно изменить.
	 * @return array[] Список результатов обновления. В каждой записи есть ID покупателя (id) и время изменения
	 *                 (updated_at, Unix-время в секундах). Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(array $data): array
	{
		// Отправляем порции и собираем результаты обновления из ответов API.
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('PATCH', '/api/v4/customers', $batch);

			// В примере amoCRM результаты обновления покупателей находятся под ключом leads.
			foreach ($response['_embedded']['customers'] ?? $response['_embedded']['leads'] ?? [] as $record) {
				$result[] = $record;
			}
		}

		return $result;
	}

	/**
	 * Включает или выключает покупателей и задаёт режим через PATCH /api/v4/customers/mode.
	 *
	 * Пример включения покупателей в режиме сегментации
	 *
	 *     $mode = $customers->setMode('segments', true);
	 *
	 * $isEnabled применяется ко всему аккаунту. В режиме segments доступны сегменты, в periodicity — статусы
	 * периодических покупок.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'mode' => 'segments',
	 * 		'is_enabled' => true,
	 * 	]
	 *
	 * @param string $mode Режим покупателей. segments — сегментация, periodicity — периодические покупки.
	 * @param bool $isEnabled Признак включения покупателей.
	 * @return array Режим (mode) и состояние (is_enabled), которые вернула amoCRM.
	 * @throws AmocrmException Если запрос отклонён. Для смены режима нужны права администратора.
	 */
	public function setMode(string $mode, bool $isEnabled): array
	{
		return $this->client->request('PATCH', '/api/v4/customers/mode', ['mode' => $mode, 'is_enabled' => $isEnabled]);
	}

	/**
	 * Получает страницу транзакций аккаунта через GET /api/v4/customers/transactions.
	 * При переданном ID покупателя запрашивает /api/v4/customers/{customer_id}/transactions.
	 *
	 * Пример получения первой страницы транзакций покупателя 10
	 *
	 * 	$page = $customers->findTransactions([
	 * 		'page' => 1,
	 * 		'limit' => 25,
	 * 	], 10);
	 *
	 * filter['id'] можно передать целым числом или списком ID. Если $customerId передан, amoCRM ищет покупки
	 * только у этого покупателя.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'customer_id' => 10,
	 * 			'price' => 1500,
	 * 			'completed_at' => 1796803200,
	 * 			'is_deleted' => false,
	 * 		],
	 * 	]
	 *
	 * @param array $params Параметры page, limit (до 250) и filter['id'] для отбора транзакций по ID.
	 * @param int|null $customerId ID покупателя. Если его не передать, поиск идёт по всему аккаунту.
	 * @return array[] Список транзакций с id, customer_id, price и другими полями. При пустом ответе возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findTransactions(array $params = [], ?int $customerId = null): array
	{
		// Выбираем путь к транзакциям всего аккаунта или одного покупателя.
		$path = '/api/v4/customers';

		if ($customerId !== null) {
			$path .= '/' . $customerId;
		}

		// Добавляем параметры поиска и постраничной выдачи.
		$path .= '/transactions';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['transactions'] ?? [];
	}

	/**
	 * Получает одну транзакцию по ID.
	 *
	 * Пример получения транзакции 20 покупателя 10
	 *
	 *     $transaction = $customers->findTransactionById(20, 10);
	 *
	 * $id относится к транзакции. Если $customerId не указан, используется общий маршрут
	 * /api/v4/customers/transactions/{id}.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 20,
	 * 		'customer_id' => 10,
	 * 		'price' => 1500,
	 * 		'completed_at' => 1796803200,
	 * 		'is_deleted' => false,
	 * 	]
	 *
	 * @param int $id ID транзакции.
	 * @param int|null $customerId ID покупателя для поиска в его транзакциях.
	 * @return array Данные одной транзакции, например id, customer_id, price и completed_at. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findTransactionById(int $id, ?int $customerId = null): array
	{
		// Собираем путь к транзакции с ID покупателя, если он передан.
		$path = '/api/v4/customers';

		if ($customerId !== null) {
			$path .= '/' . $customerId;
		}

		return $this->client->request('GET', $path . '/transactions/' . $id);
	}

	/**
	 * Добавляет транзакции покупателю через POST /api/v4/customers/{customer_id}/transactions, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример регистрации одной покупки на сумму 1500 у покупателя 10
	 *
	 * 	$created = $customers->createTransactions(10, [
	 * 		[
	 * 			'price' => 1500,
	 * 			'comment' => 'Повторная покупка',
	 * 		],
	 * 	]);
	 *
	 * Для одной покупки $data всё равно является списком. Пример привязки товара к покупке в одном элементе
	 * $data.
	 * 	[
	 * 		'price' => 1500,
	 * 		'_embedded' => [
	 * 			'catalog_elements' => [
	 * 				[
	 * 					'id' => 1677,
	 * 					'metadata' => [
	 * 						'catalog_id' => 1079,
	 * 						'quantity' => 2,
	 * 					],
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'customer_id' => 10,
	 * 			'request_id' => '0',
	 * 		],
	 * 	]
	 *
	 * @param int $customerId ID покупателя.
	 * @param array $data Список транзакций. В каждой записи обязательна сумма покупки (price).
	 *                    Дополнительно можно указать comment, completed_at, next_price, next_date и created_by.
	 *                    Для товара в _embedded['catalog_elements'] передайте id и metadata с catalog_id и quantity.
	 * @return array[] Список созданных транзакций с id, customer_id и request_id. Пустой вход возвращает [].
	 * @see https://github.com/amocrm/amocrm-api-php/blob/master/src/AmoCRM/EntitiesServices/Customers/Transactions.php
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function createTransactions(int $customerId, array $data): array
	{
		// Отправляем порции и собираем созданные транзакции из ответов API.
		$path = '/api/v4/customers/' . $customerId . '/transactions';
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('POST', $path, $batch);

			foreach ($response['_embedded']['transactions'] ?? [] as $transaction) {
				$result[] = $transaction;
			}
		}

		return $result;
	}

	/**
	 * Удаляет одну транзакцию по ID.
	 *
	 * Пример удаления транзакции 20 покупателя 10
	 *
	 *     $customers->deleteTransaction(20, 10);
	 *
	 * Если $customerId указан, удаление идёт через /api/v4/customers/{customer_id}/transactions/{id}.
	 *
	 * Результат вызова
	 *
	 * HTTP 204 без тела. Метод возвращает void.
	 *
	 * @param int $id ID транзакции.
	 * @param int|null $customerId ID покупателя для удаления по пути его транзакций.
	 * @return void При успешном удалении amoCRM отвечает HTTP 204 без тела.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function deleteTransaction(int $id, ?int $customerId = null): void
	{
		// Собираем путь к транзакции с ID покупателя, если он передан.
		$path = '/api/v4/customers';

		if ($customerId !== null) {
			$path .= '/' . $customerId;
		}

		$this->client->request('DELETE', $path . '/transactions/' . $id);
	}

	/**
	 * Начисляет или списывает бонусы через POST /api/v4/customers/{id}/bonus_points.
	 *
	 * Пример начисления 500 баллов покупателю 10
	 *
	 * 	$balance = $customers->changeBonusPoints(10, [
	 * 		'earn' => 500,
	 * 	]);
	 *
	 * Пример списания 100 баллов
	 *
	 * 	$balance = $customers->changeBonusPoints(10, [
	 * 		'redeem' => 100,
	 * 	]);
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'bonus_points' => 750,
	 * 	]
	 *
	 * @param int $id ID покупателя.
	 * @param array $data Передайте одно поле с количеством баллов. earn — начислить, redeem — списать.
	 * @return array Баланс бонусов после операции в поле bonus_points.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function changeBonusPoints(int $id, array $data): array
	{
		return $this->client->request('POST', '/api/v4/customers/' . $id . '/bonus_points', $data);
	}
}
