<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/** @see https://www.amocrm.ru/developers/content/crm_platform/companies-api */
class Company
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий компаний для этого клиента.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $companies = new \Amocrm\Repository\Company($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Создаёт компании через POST /api/v4/companies, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример создания одной компании. Данные компании передаём внутри списка.
	 *
	 * 	$created = $companies->create([
	 * 		[
	 * 			'name' => 'Компания',
	 * 		],
	 * 	]);
	 *
	 * name — название компании, responsible_user_id — ответственный. Дополнительные поля передаются через
	 * custom_fields_values, теги — через _embedded['tags'] или tags_to_add. request_id (строка) позволяет
	 * сопоставить результат с записью запроса.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 30,
	 * 			'request_id' => '0',
	 * 		],
	 * 	]
	 *
	 * @param array $data Список компаний для создания.
	 *                    Телефон и почту можно передать в custom_fields_values с кодами полей PHONE и EMAIL.
	 * @return array[] Список результатов создания. В каждой записи есть ID компании (id) и request_id из запроса.
	 *                 Если request_id не передан, amoCRM вернёт порядковый номер записи. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		// Отправляем порции и собираем результаты создания из ответов API.
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('POST', '/api/v4/companies', $batch);

			foreach ($response['_embedded']['companies'] ?? [] as $record) {
				$result[] = $record;
			}
		}

		return $result;
	}

	/**
	 * Получает компанию через GET /api/v4/companies/{id}.
	 *
	 * Пример получения компании 30 вместе с её контактами и сделками
	 *
	 *     $company = $companies->findById(30, 'contacts,leads');
	 *
	 * Если $with пуст, возвращаются основные данные. Для $with используйте contacts, leads, customers,
	 * catalog_elements. Связанные записи обычно находятся в _embedded.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 30,
	 * 		'name' => 'Компания',
	 * 		'responsible_user_id' => 12,
	 * 	]
	 *
	 * @param int $id ID компании в amoCRM.
	 * @param string $with Дополнительные данные через запятую. Доступны contacts, leads, customers и catalog_elements.
	 * @return array Данные одной компании, например id, name и responsible_user_id. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(int $id, string $with = ''): array
	{
		// Добавляем with к пути компании, если запрошены дополнительные данные.
		$path = '/api/v4/companies/' . $id;

		if ($with !== '') {
			$path .= '?with=' . rawurlencode($with);
		}

		return $this->client->request('GET', $path);
	}

	/**
	 * Получает компании через GET /api/v4/companies с filter[id], до 25 ID за запрос.
	 * Для filter[id] в аккаунте должна быть подключена API-фильтрация.
	 *
	 * Пример получения компаний 30 и 31 вместе с их контактами
	 *
	 * 	$found = $companies->findByIds([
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
	 * 			'name' => 'Компания',
	 * 			'responsible_user_id' => 12,
	 * 		],
	 * 	]
	 *
	 * @param int[] $ids Список ID компаний.
	 * @param string $with Дополнительные данные через запятую, например 'contacts,leads'.
	 * @return array[] Список найденных компаний без повторов, в порядке ответов amoCRM.
	 *                 Если ни одна компания не найдена или список ID пустой, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 * @see https://www.amocrm.ru/developers/content/crm_platform/filters-api
	 */
	public function findByIds(array $ids, string $with = ''): array
	{
		// Убираем повторяющиеся ID перед запросами и готовим список ожидаемых компаний.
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
			$response = $this->client->request('GET', '/api/v4/companies?' . $query);

			// Собираем только запрошенные компании в порядке, в котором их вернула amoCRM.
			foreach ($response['_embedded']['companies'] ?? [] as $company) {
				if (isset($pendingIds[$company['id']])) {
					$result[] = $company;
					unset($pendingIds[$company['id']]);
				}
			}
		}

		return $result;
	}

	/**
	 * Получает одну страницу компаний через GET /api/v4/companies, до 250 компаний на странице.
	 * Для параметров filter[...] в аккаунте должна быть подключена API-фильтрация.
	 *
	 * Пример получения первой страницы компаний с их контактами
	 *
	 * 	$page = $companies->findByFilter([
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
	 * 			'name' => 'Компания',
	 * 			'responsible_user_id' => 12,
	 * 		],
	 * 	]
	 *
	 * @param array $params Параметры запроса. page задаёт номер страницы, limit — её размер.
	 *                      Для сортировки можно передать order с ключом updated_at или id и значением asc или desc.
	 * @return array[] Список компаний на запрошенной странице. Если в ответе amoCRM нет списка, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 * @see https://www.amocrm.ru/developers/content/crm_platform/filters-api
	 */
	public function findByFilter(array $params = []): array
	{
		// Собираем путь со строкой запроса из переданных параметров.
		$path = '/api/v4/companies';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['companies'] ?? [];
	}

	/**
	 * Обновляет компании через PATCH /api/v4/companies, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример изменения названия компании 30
	 *
	 * 	$updated = $companies->update([
	 * 		[
	 * 			'id' => 30,
	 * 			'name' => 'Новое название',
	 * 		],
	 * 	]);
	 *
	 * name — название компании, responsible_user_id — ответственный. Дополнительные поля передаются через
	 * custom_fields_values, теги — через _embedded['tags'] или tags_to_add. Каждой записи нужен id.
	 * Передавайте только нужные изменения.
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
	 * @param array $data Список компаний для обновления.
	 *                    Для каждой компании передайте id и поля, которые нужно изменить.
	 * @return array[] Список результатов обновления. В каждой записи есть ID компании (id) и время изменения
	 *                 (updated_at, Unix-время в секундах). Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(array $data): array
	{
		// Отправляем порции и собираем результаты обновления из ответов API.
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('PATCH', '/api/v4/companies', $batch);

			foreach ($response['_embedded']['companies'] ?? [] as $record) {
				$result[] = $record;
			}
		}

		return $result;
	}
}
