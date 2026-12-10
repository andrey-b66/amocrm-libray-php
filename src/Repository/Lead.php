<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/** @see https://www.amocrm.ru/developers/content/crm_platform/leads-api */
class Lead
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий сделок для этого клиента.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $leads = new \Amocrm\Repository\Lead($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Создаёт сделки через POST /api/v4/leads, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример создания двух сделок одним вызовом
	 *
	 * 	$created = $leads->create([
	 * 		[
	 * 			'name' => 'Новая заявка',
	 * 			'price' => 1000,
	 * 		],
	 * 		[
	 * 			'name' => 'Повторная заявка',
	 * 		],
	 * 	]);
	 *
	 * Пример создания сделки в конкретном этапе с существующим контактом
	 *
	 * 	$linked = $leads->create([
	 * 		[
	 * 			'name' => 'Заявка с сайта',
	 * 			'pipeline_id' => 13513,
	 * 			'status_id' => 30846280,
	 * 			'_embedded' => [
	 * 				'contacts' => [
	 * 					[
	 * 						'id' => 20,
	 * 						'is_main' => true,
	 * 					],
	 * 				],
	 * 			],
	 * 			'request_id' => 'web-1',
	 * 		],
	 * 	]);
	 *
	 * name — название, price — бюджет, pipeline_id и status_id — воронка и этап, responsible_user_id —
	 * ответственный. В _embedded можно передать связи по ID, а в custom_fields_values — значения полей.
	 * request_id (строка) позволяет сопоставить результат с записью запроса.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	$created = [
	 * 		[
	 * 			'id' => 10,
	 * 			'request_id' => '0',
	 * 		],
	 * 		[
	 * 			'id' => 11,
	 * 			'request_id' => '1',
	 * 		],
	 * 	];
	 * 	$linked = [
	 * 		[
	 * 			'id' => 12,
	 * 			'request_id' => 'web-1',
	 * 		],
	 * 	];
	 *
	 * @param array $data Список сделок для создания.
	 *                    Поддерживаются поля API, например price, pipeline_id, status_id и custom_fields_values.
	 * @return array[] Список результатов создания. В каждой записи есть ID сделки (id) и идентификатор,
	 *                 переданный в запросе (request_id). Если его не передали, amoCRM вернёт номер записи в запросе.
	 *                 Если передан пустой список, результат тоже пустой ([]).
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		// Отправляем порции и собираем созданные сделки из ответов API.
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('POST', '/api/v4/leads', $batch);

			foreach ($response['_embedded']['leads'] ?? [] as $record) {
				$result[] = $record;
			}
		}

		return $result;
	}

	/**
	 * Создаёт сделки через POST /api/v4/leads/complex, до 50 за запрос.
	 * Если в интеграции включён контроль дублей, amoCRM может объединить данные с существующей сделкой.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример создания сделки вместе с новым контактом
	 *
	 * 	$created = $leads->createComplex([
	 * 		[
	 * 			'name' => 'Заявка с сайта',
	 * 			'_embedded' => [
	 * 				'contacts' => [
	 * 					[
	 * 						'first_name' => 'Иван',
	 * 					],
	 * 				],
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * Передайте список сделок. У сделки можно указать name, price, pipeline_id, status_id, responsible_user_id
	 * и request_id. Вложенный контакт или компания передаются списком из одной записи в _embedded.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 10,
	 * 			'contact_id' => 20,
	 * 			'company_id' => null,
	 * 			'merged' => false,
	 * 			'request_id' => [
	 * 				'0',
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param array $data Список сделок, даже если сделка одна.
	 *                    В _embedded['contacts'] и _embedded['companies'] каждой сделки можно передать по одной
	 *                    записи с ID или полями новой сущности. Лимит API — 40 значений доп. полей на сущность.
	 * @return array[] Список результатов создания. В каждой записи есть ID сделки (id), контакта (contact_id)
	 *                 и компании (company_id). Если контакта или компании нет, соответствующее поле равно null.
	 *                 Поле merged показывает, произошло ли объединение с дублем. В request_id — список
	 *                 идентификаторов из запроса. Если передан пустой список, результат тоже пустой ([]).
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function createComplex(array $data): array
	{
		// Отправляем порции и собираем сделки с данными связанных сущностей из ответов API.
		$result = [];

		foreach (array_chunk($data, 50) as $batch) {
			$response = $this->client->request('POST', '/api/v4/leads/complex', $batch);

			foreach ($response as $record) {
				$result[] = $record;
			}
		}

		return $result;
	}

	/**
	 * Получает сделку через GET /api/v4/leads/{id}.
	 *
	 * Пример получения сделки 10 вместе с её контактами
	 *
	 *     $lead = $leads->findById(10, 'contacts');
	 *
	 * Если $with пуст, возвращаются основные данные. Для $with используйте contacts, loss_reason, source,
	 * source_id, catalog_elements, is_price_modified_by_robot или only_deleted. Для only_deleted amoCRM вернёт
	 * сокращённую модель сделки из корзины, включая is_deleted, updated_at и updated_by.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 10,
	 * 		'name' => 'Заявка',
	 * 		'price' => 1000,
	 * 		'pipeline_id' => 13513,
	 * 		'status_id' => 30846280,
	 * 	]
	 *
	 * @param int $id ID сделки в amoCRM.
	 * @param string $with Дополнительные данные через запятую, например 'contacts,loss_reason'.
	 * @return array Данные одной сделки, например id, name и price. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(int $id, string $with = ''): array
	{
		// Добавляем with к пути сделки, если запрошены дополнительные данные.
		$path = '/api/v4/leads/' . $id;

		if ($with !== '') {
			$path .= '?with=' . rawurlencode($with);
		}

		return $this->client->request('GET', $path);
	}

	/**
	 * Получает сделки через GET /api/v4/leads с filter[id], до 25 ID за запрос.
	 * Для filter[id] в аккаунте должна быть подключена API-фильтрация.
	 *
	 * Пример получения сделок 10 и 11 вместе с их контактами
	 *
	 * 	$found = $leads->findByIds([
	 * 		10,
	 * 		11,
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
	 * 			'id' => 10,
	 * 			'name' => 'Заявка',
	 * 			'price' => 1000,
	 * 			'pipeline_id' => 13513,
	 * 			'status_id' => 30846280,
	 * 		],
	 * 	]
	 *
	 * @param int[] $ids Список ID сделок.
	 * @param string $with Дополнительные данные через запятую, например 'contacts,source'.
	 * @return array[] Список найденных сделок без повторов, в порядке ответов amoCRM.
	 *                 Если ни одна сделка не найдена или список ID пустой, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 * @see https://www.amocrm.ru/developers/content/crm_platform/filters-api
	 */
	public function findByIds(array $ids, string $with = ''): array
	{
		// Убираем повторяющиеся ID перед запросами и готовим список ожидаемых сделок.
		$ids = array_unique($ids);
		$pendingIds = array_fill_keys($ids, true);
		$result = [];

		foreach (array_chunk($ids, 25) as $chunk) {
			// Добавляем with к параметрам каждой порции, если он передан.
			$params = ['filter' => ['id' => $chunk], 'limit' => count($chunk)];

			if ($with !== '') {
				$params['with'] = $with;
			}

			$query = http_build_query($params);
			$response = $this->client->request('GET', '/api/v4/leads?' . $query);

			// Собираем только запрошенные сделки в порядке, в котором их вернула amoCRM.
			foreach ($response['_embedded']['leads'] ?? [] as $lead) {
				if (isset($pendingIds[$lead['id']])) {
					$result[] = $lead;
					unset($pendingIds[$lead['id']]);
				}
			}
		}

		return $result;
	}

	/**
	 * Получает одну страницу сделок через GET /api/v4/leads. Размер страницы — до 250 сделок.
	 * Для параметров filter[...] в аккаунте должна быть подключена API-фильтрация.
	 *
	 * Пример получения второй страницы сделок из воронки 123 с их контактами
	 *
	 * 	$page = $leads->findByFilter([
	 * 		'filter' => [
	 * 			'pipeline_id' => [
	 * 				123,
	 * 			],
	 * 		],
	 * 		'page' => 2,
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
	 * 			'id' => 10,
	 * 			'name' => 'Заявка',
	 * 			'price' => 1000,
	 * 			'pipeline_id' => 13513,
	 * 			'status_id' => 30846280,
	 * 		],
	 * 	]
	 *
	 * @param array $params Параметры запроса. page задаёт номер страницы, limit — её размер.
	 *                      Для фильтра по статусу передайте pipeline_id и status_id в одном элементе filter['statuses'].
	 *                      Дополнительные данные можно запросить ключом with, например 'contacts,source'.
	 * @return array[] Список сделок на запрошенной странице. Если в ответе amoCRM нет списка, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 * @see https://www.amocrm.ru/developers/content/crm_platform/filters-api
	 */
	public function findByFilter(array $params = []): array
	{
		// Собираем путь со строкой запроса из переданных параметров.
		$path = '/api/v4/leads';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['leads'] ?? [];
	}

	/**
	 * Обновляет сделки через PATCH /api/v4/leads, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример обновления бюджета одной сделки. Даже одну сделку передаём списком.
	 *
	 * 	$updated = $leads->update([
	 * 		[
	 * 			'id' => 10,
	 * 			'price' => 1500,
	 * 		],
	 * 	]);
	 *
	 * name — название, price — бюджет, pipeline_id и status_id — воронка и этап, responsible_user_id —
	 * ответственный. В _embedded можно передать связи по ID, а в custom_fields_values — значения полей. Каждой
	 * записи нужен id. Передавайте только нужные изменения.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 10,
	 * 			'updated_at' => 1796803200,
	 * 		],
	 * 		[
	 * 			'id' => 20,
	 * 			'updated_at' => 1796803200,
	 * 		],
	 * 	]
	 *
	 * @param array $data Список сделок для обновления.
	 *                    Для каждой сделки передайте id и поля, которые нужно изменить.
	 * @return array[] Список результатов обновления. В каждой записи есть ID сделки (id) и время изменения
	 *                 (updated_at, Unix-время в секундах). Если передан пустой список, результат тоже пустой ([]).
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(array $data): array
	{
		// Отправляем порции и собираем обновлённые сделки из ответов API.
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('PATCH', '/api/v4/leads', $batch);

			foreach ($response['_embedded']['leads'] ?? [] as $record) {
				$result[] = $record;
			}
		}

		return $result;
	}
}
