<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/** @see https://www.amocrm.ru/developers/content/crm_platform/tags-api */
class Tag
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий тегов.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $tags = new \Amocrm\Repository\Tag($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Получает одну страницу справочника тегов через GET /api/v4/{entity_type}/tags.
	 * У каждого типа сущностей свой справочник тегов.
	 *
	 * Пример поиска тега сделок по точному названию
	 *
	 * 	$found = $tags->getList('leads', [
	 * 		'filter' => [
	 * 			'name' => 'С сайта',
	 * 		],
	 * 	]);
	 *
	 * filter['id'] принимает список ID, filter['name'] задаёт название, query ищет по названию. Цвета есть у
	 * тегов сделок.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'name' => 'С сайта',
	 * 			'color' => 'DDEBB5',
	 * 		],
	 * 	]
	 *
	 * @param string $entityType Тип сущностей, например 'leads', 'contacts', 'companies' или 'customers'.
	 * @param array $params Параметры запроса, например page, limit (до 250), filter['name'], filter['id'] или query.
	 * @return array[] Список тегов с id, name и color. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function getList(string $entityType, array $params = []): array
	{
		// Собираем путь к справочнику тегов и добавляем параметры запроса.
		$path = '/api/v4/' . rawurlencode($entityType) . '/tags';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['tags'] ?? [];
	}

	/**
	 * Добавляет теги в справочник через POST /api/v4/{entity_type}/tags, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример создания тега сделок с цветом
	 *
	 * 	$created = $tags->create('leads', [
	 * 		[
	 * 			'name' => 'С сайта',
	 * 			'color' => 'DDEBB5',
	 * 		],
	 * 	]);
	 *
	 * В каждой записи укажите name. Для сделок color задаётся шестью шестнадцатеричными символами без # из
	 * палитры amoCRM. Дополнительно можно передать request_id.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'name' => 'С сайта',
	 * 			'color' => 'DDEBB5',
	 * 			'request_id' => '0',
	 * 		],
	 * 	]
	 *
	 * @param string $entityType Тип сущностей, например 'leads', 'contacts', 'companies' или 'customers'.
	 * @param array $data Список тегов с name. Цвет color можно указать для тегов сделок.
	 * @return array[] Теги с id, name, color и request_id. Если тег с таким названием уже есть, amoCRM вернёт его ID.
	 *                 Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(string $entityType, array $data): array
	{
		// Отправляем порции и собираем теги из ответов API.
		$path = '/api/v4/' . rawurlencode($entityType) . '/tags';
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('POST', $path, $batch);

			foreach ($response['_embedded']['tags'] ?? [] as $tag) {
				$result[] = $tag;
			}
		}

		return $result;
	}

	/**
	 * Заменяет набор тегов одной сущности через PATCH /api/v4/{entity_type}/{id}.
	 * Теги, отсутствующие в переданном списке, будут сняты с сущности.
	 *
	 * Пример назначения сделке 10 двух тегов по ID и названию
	 *
	 * 	$updated = $tags->setForEntity('leads', 10, [
	 * 		[
	 * 			'id' => 20,
	 * 		],
	 * 		[
	 * 			'name' => 'С сайта',
	 * 		],
	 * 	]);
	 *
	 * $tags задаёт итоговый набор. Например, если были 20 и 21, а переданы 20 и 22, тег 20 останется, 22
	 * добавится, 21 снимется. Для снятия всех тегов используйте clearForEntity().
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 10,
	 * 		'updated_at' => 1796803200,
	 * 	]
	 *
	 * @param string $entityType Тип сущности, например 'leads', 'contacts', 'companies' или 'customers'.
	 * @param int $id ID сущности.
	 * @param array $tags Полный список тегов, которые должны остаться у сущности. Для каждого укажите id или name.
	 * @return array Данные обновлённой сущности из ответа API, например id и updated_at. При пустом ответе возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function setForEntity(string $entityType, int $id, array $tags): array
	{
		// Передаём полный набор тегов в формате API.
		$path = '/api/v4/' . rawurlencode($entityType) . '/' . $id;

		return $this->client->request('PATCH', $path, ['_embedded' => ['tags' => $tags]]);
	}

	/**
	 * Заменяет наборы тегов нескольких сущностей одного типа через PATCH /api/v4/{entity_type}, до 250 за запрос.
	 * Для каждой сущности передаётся полный итоговый список тегов. Теги из списка останутся или добавятся,
	 * а все остальные теги этой сущности будут сняты.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример замены тегов у двух сделок. Если у сделки 10 были теги 20 и 21, после вызова у неё будут теги 20 и 22.
	 * Тег 20 останется, тег 21 снимется, тег 22 добавится. Со сделки 11 снимутся все теги.
	 *
	 * 	$updated = $tags->setForEntities('leads', [
	 * 		[
	 * 			'id' => 10,
	 * 			'_embedded' => [
	 * 				'tags' => [
	 * 					[
	 * 						'id' => 20,
	 * 					],
	 * 					[
	 * 						'id' => 22,
	 * 					],
	 * 				],
	 * 			],
	 * 		],
	 * 		[
	 * 			'id' => 11,
	 * 			'_embedded' => [
	 * 				'tags' => null,
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * Задайте id и _embedded['tags'] для каждой карточки. Передайте null вместо списка, чтобы снять все теги
	 * этой карточки.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 10,
	 * 			'updated_at' => 1796803200,
	 * 		],
	 * 		[
	 * 			'id' => 11,
	 * 			'updated_at' => 1796803200,
	 * 		],
	 * 	]
	 *
	 * @param string $entityType Тип сущностей, например 'leads', 'contacts', 'companies' или 'customers'.
	 * @param array $data Список сущностей с id. В _embedded['tags'] передайте итоговый список тегов этой сущности
	 *                    или null, чтобы снять все её теги.
	 * @return array[] Данные обновлённых сущностей из ответа API, например id и updated_at. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function setForEntities(string $entityType, array $data): array
	{
		// Отправляем порции и собираем данные обновлённых сущностей из ответов API.
		$path = '/api/v4/' . rawurlencode($entityType);
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('PATCH', $path, $batch);

			// Для покупателей учитываем ключ leads из примера ответа amoCRM на PATCH /customers.
			$entities = $response['_embedded'][$entityType] ?? [];

			if ($entityType === 'customers') {
				$entities = $response['_embedded']['customers'] ?? $response['_embedded']['leads'] ?? [];
			}

			foreach ($entities as $entity) {
				$result[] = $entity;
			}
		}

		return $result;
	}

	/**
	 * Снимает все теги с одной сущности через PATCH /api/v4/{entity_type}/{id}.
	 *
	 * Пример снятия всех тегов со сделки 10
	 *
	 *     $updated = $tags->clearForEntity('leads', 10);
	 *
	 * $entityType и $id определяют карточку. Метод отправляет _embedded['tags'] со значением null.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 10,
	 * 		'updated_at' => 1796803200,
	 * 	]
	 *
	 * @param string $entityType Тип сущности, например 'leads', 'contacts', 'companies' или 'customers'.
	 * @param int $id ID сущности.
	 * @return array Данные обновлённой сущности из ответа API, например id и updated_at. При пустом ответе возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function clearForEntity(string $entityType, int $id): array
	{
		// Отправляем null вместо списка тегов, чтобы снять все связи с тегами сущности.
		$path = '/api/v4/' . rawurlencode($entityType) . '/' . $id;

		return $this->client->request('PATCH', $path, ['_embedded' => ['tags' => null]]);
	}
}
