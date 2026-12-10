<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/** @see https://www.amocrm.ru/developers/content/crm_platform/catalogs-api */
class Catalog
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий списков и их элементов.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $catalogs = new \Amocrm\Repository\Catalog($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Получает одну страницу списков через GET /api/v4/catalogs.
	 *
	 * Пример получения первой страницы списков
	 *
	 * 	$page = $catalogs->getList([
	 * 		'page' => 1,
	 * 		'limit' => 10,
	 * 	]);
	 *
	 * page — номер страницы, limit — число списков в выдаче. Данные страницы и ссылки остаются в HTTP-ответе.
	 * Метод возвращает только записи из _embedded['catalogs'].
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 10,
	 * 			'name' => 'Поставщики',
	 * 			'type' => 'regular',
	 * 			'can_add_elements' => true,
	 * 		],
	 * 	]
	 *
	 * @param array $params Номер страницы (page) и размер страницы (limit).
	 * @return array[] Список записей с данными списков. Если в ответе amoCRM нет списка, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function getList(array $params = []): array
	{
		// Собираем путь со строкой запроса из переданных параметров.
		$path = '/api/v4/catalogs';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['catalogs'] ?? [];
	}

	/**
	 * Получает список через GET /api/v4/catalogs/{id}.
	 *
	 * Пример получения списка 10
	 *
	 *     $catalog = $catalogs->findById(10);
	 *
	 * Передайте ID списка, например из результата getList().
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 10,
	 * 		'name' => 'Поставщики',
	 * 		'type' => 'regular',
	 * 		'can_add_elements' => true,
	 * 	]
	 *
	 * @param int $id ID списка.
	 * @return array Данные одного списка, например id, name и type. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(int $id): array
	{
		return $this->client->request('GET', '/api/v4/catalogs/' . $id);
	}

	/**
	 * Создаёт списки через POST /api/v4/catalogs. В аккаунте может быть до 10 списков.
	 *
	 * Пример создания обычного списка
	 *
	 * 	$created = $catalogs->create([
	 * 		[
	 * 			'name' => 'Поставщики',
	 * 			'type' => 'regular',
	 * 		],
	 * 	]);
	 *
	 * Для каждого списка доступны type (по умолчанию regular), sort, can_add_elements, can_link_multiple и
	 * request_id. name обязателен.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 10,
	 * 			'name' => 'Поставщики',
	 * 			'type' => 'regular',
	 * 			'can_add_elements' => true,
	 * 		],
	 * 	]
	 *
	 * @param array $data Список записей. Для каждой укажите name. Значение type по умолчанию — regular.
	 * @return array[] Список созданных записей с id и другими данными списка. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		// Отправляем готовые данные в amoCRM, если список записей непустой.
		if ($data === []) {
			return [];
		}

		$response = $this->client->request('POST', '/api/v4/catalogs', $data);

		return $response['_embedded']['catalogs'] ?? [];
	}

	/**
	 * Обновляет списки через PATCH /api/v4/catalogs.
	 *
	 * Пример изменения названия списка 10
	 *
	 * 	$updated = $catalogs->update([
	 * 		[
	 * 			'id' => 10,
	 * 			'name' => 'Основные поставщики',
	 * 		],
	 * 	]);
	 *
	 * Для каждого списка передайте id и name. Можно изменить can_add_elements и can_link_multiple, а также
	 * передать request_id для сопоставления.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 10,
	 * 			'name' => 'Основные поставщики',
	 * 			'type' => 'regular',
	 * 		],
	 * 	]
	 *
	 * @param array $data Список записей с id, name и остальными изменяемыми полями.
	 * @return array[] Список обновлённых записей с id и другими данными списка. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(array $data): array
	{
		// Отправляем на обновление только непустой список записей.
		if ($data === []) {
			return [];
		}

		$response = $this->client->request('PATCH', '/api/v4/catalogs', $data);

		return $response['_embedded']['catalogs'] ?? [];
	}

	/**
	 * Получает одну страницу элементов через GET /api/v4/catalogs/{catalog_id}/elements.
	 *
	 * Пример поиска элементов списка 10 по названию
	 *
	 * 	$page = $catalogs->findElementsByFilter(10, [
	 * 		'query' => 'Север',
	 * 		'limit' => 25,
	 * 	]);
	 *
	 * filter['id'] — один ID или список целых ID. query ищет по заполненным полям, with => 'invoice_link'
	 * запрашивает ссылку на печатную форму счёта.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'catalog_id' => 10,
	 * 			'name' => 'Поставщик Север',
	 * 			'custom_fields_values' => null,
	 * 		],
	 * 	]
	 *
	 * @param int $catalogId ID списка.
	 * @param array $params Параметры API, например page, limit (до 250), query, filter['id'] или with.
	 * @return array[] Список элементов на запрошенной странице. Если в ответе amoCRM нет списка, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findElementsByFilter(int $catalogId, array $params = []): array
	{
		// Собираем путь к элементам и добавляем параметры запроса.
		$path = '/api/v4/catalogs/' . $catalogId . '/elements';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['elements'] ?? [];
	}

	/**
	 * Получает один элемент через GET /api/v4/catalogs/{catalog_id}/elements/{id}.
	 *
	 * Пример запроса элемента 20 из списка счетов 10 со ссылкой на печатную форму
	 *
	 *     $element = $catalogs->findElementById(10, 20, 'invoice_link');
	 *
	 * Для обычного списка invoice_link будет null, если его запросили. ID списка и ID элемента передаются
	 * отдельно.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 20,
	 * 		'catalog_id' => 10,
	 * 		'name' => 'Поставщик Север',
	 * 		'custom_fields_values' => null,
	 * 	]
	 *
	 * @param int $catalogId ID списка.
	 * @param int $id ID элемента.
	 * @param string $with Значение invoice_link запрашивает ссылку на печатную форму счёта.
	 * @return array Данные одного элемента, например id, catalog_id и name. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findElementById(int $catalogId, int $id, string $with = ''): array
	{
		// Добавляем with к пути элемента, если запрошены дополнительные данные.
		$path = '/api/v4/catalogs/' . $catalogId . '/elements/' . $id;

		if ($with !== '') {
			$path .= '?with=' . rawurlencode($with);
		}

		return $this->client->request('GET', $path);
	}

	/**
	 * Получает элементы одного списка по ID через filter[id], до 25 ID за запрос.
	 *
	 * Пример получения элементов 20 и 21 из списка 10
	 *
	 * 	$elements = $catalogs->findElementsByIds(10, [
	 * 		20,
	 * 		21,
	 * 	]);
	 *
	 * Элементы с этими ID ищутся только в указанном списке. Метод удаляет повторные ID и запрашивает до 25 за
	 * раз.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'catalog_id' => 10,
	 * 			'name' => 'Поставщик Север',
	 * 			'custom_fields_values' => null,
	 * 		],
	 * 	]
	 *
	 * @param int $catalogId ID списка.
	 * @param int[] $ids ID элементов списка.
	 * @param string $with Значение invoice_link запрашивает ссылки на печатные формы счетов.
	 * @return array[] Найденные элементы без повторов в порядке ответов amoCRM. Если ничего не найдено, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findElementsByIds(int $catalogId, array $ids, string $with = ''): array
	{
		// Убираем повторяющиеся ID и готовим список ожидаемых элементов.
		$ids = array_unique($ids);
		$pendingIds = array_fill_keys($ids, true);
		$path = '/api/v4/catalogs/' . $catalogId . '/elements';
		$result = [];

		foreach (array_chunk($ids, 25) as $chunk) {
			// Запрашиваем элементы по ID текущей порции и добавляем with, если он передан.
			$params = ['filter' => ['id' => $chunk], 'limit' => count($chunk)];

			if ($with !== '') {
				$params['with'] = $with;
			}

			$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
			$response = $this->client->request('GET', $path . '?' . $query);

			// Собираем только запрошенные элементы в порядке ответов amoCRM.
			foreach ($response['_embedded']['elements'] ?? [] as $element) {
				if (isset($pendingIds[$element['id']])) {
					$result[] = $element;
					unset($pendingIds[$element['id']]);
				}
			}
		}

		return $result;
	}

	/**
	 * Добавляет элементы через POST /api/v4/catalogs/{catalog_id}/elements, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример добавления одного элемента в список 10
	 *
	 * 	$created = $catalogs->createElements(10, [
	 * 		[
	 * 			'name' => 'Поставщик Север',
	 * 		],
	 * 	]);
	 *
	 * name обязателен, request_id можно указать для сопоставления.
	 *
	 * Пример записи в custom_fields_values
	 *
	 * 	[
	 * 		'field_id' => 14563,
	 * 		'values' => [
	 * 			[
	 * 				'value' => 'Север',
	 * 			],
	 * 		],
	 * 	]
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'catalog_id' => 10,
	 * 			'name' => 'Поставщик Север',
	 * 			'custom_fields_values' => null,
	 * 		],
	 * 	]
	 *
	 * @param int $catalogId ID списка.
	 * @param array $data Список элементов с name. Дополнительные поля передаются в custom_fields_values.
	 * @return array[] Список созданных элементов с их ID и остальными данными из ответа. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function createElements(int $catalogId, array $data): array
	{
		// Отправляем порции и собираем созданные элементы из ответов API.
		$path = '/api/v4/catalogs/' . $catalogId . '/elements';
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('POST', $path, $batch);

			foreach ($response['_embedded']['elements'] ?? [] as $element) {
				$result[] = $element;
			}
		}

		return $result;
	}

	/**
	 * Обновляет элементы через PATCH /api/v4/catalogs/{catalog_id}/elements, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример переименования элемента 20 в списке 10
	 *
	 * 	$updated = $catalogs->updateElements(10, [
	 * 		[
	 * 			'id' => 20,
	 * 			'name' => 'Новое название',
	 * 		],
	 * 	]);
	 *
	 * Каждой записи нужны id и название в name. При необходимости добавьте custom_fields_values и request_id.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'catalog_id' => 10,
	 * 			'name' => 'Новое название',
	 * 		],
	 * 	]
	 *
	 * @param int $catalogId ID списка.
	 * @param array $data Список элементов с id, name и остальными изменяемыми полями.
	 * @return array[] Список обновлённых элементов с их ID и остальными данными из ответа. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function updateElements(int $catalogId, array $data): array
	{
		// Отправляем порции и собираем обновлённые элементы из ответов API.
		$path = '/api/v4/catalogs/' . $catalogId . '/elements';
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('PATCH', $path, $batch);

			foreach ($response['_embedded']['elements'] ?? [] as $element) {
				$result[] = $element;
			}
		}

		return $result;
	}
}
