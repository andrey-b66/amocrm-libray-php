<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/** @see https://www.amocrm.ru/developers/content/crm_platform/entity-links-api */
class Link
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий связей для этого клиента.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $links = new \Amocrm\Repository\Link($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Получает связи одной сущности через GET /api/v4/{entity_type}/{entity_id}/links.
	 *
	 * Пример проверки связи между сделкой 10 и контактом 20
	 *
	 * 	$found = $links->findById('leads', 10, [
	 * 		'to_entity_type' => 'contacts',
	 * 		'to_entity_id' => 20,
	 * 	]);
	 *
	 * Передайте to_entity_type и to_entity_id вместе. Для товара можно отфильтровать по to_catalog_id. Без
	 * фильтра возвращаются связи заданной сущности.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'to_entity_id' => 20,
	 * 			'to_entity_type' => 'contacts',
	 * 			'metadata' => [
	 * 				'main_contact' => true,
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param string $entityType Тип основной сущности, например 'leads', 'contacts', 'companies' или 'customers'.
	 * @param int $entityId ID основной сущности.
	 * @param array $filter Фильтр по связям. Передайте to_entity_id и to_entity_type вместе или укажите to_catalog_id.
	 * @return array[] Список связей с ID и типом связанной сущности (to_entity_id, to_entity_type) и её metadata.
	 *                 Если в ответе нет связей, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(string $entityType, int $entityId, array $filter = []): array
	{
		// Собираем адрес основной сущности и добавляем фильтр по её связям.
		$path = '/api/v4/' . rawurlencode($entityType) . '/' . $entityId . '/links';
		$query = http_build_query(['filter' => $filter], '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['links'] ?? [];
	}

	/**
	 * Получает связи нескольких сущностей одного типа через GET /api/v4/{entity_type}/links.
	 *
	 * Пример получения связей сделок 10 и 11. В результате entity_id показывает, к какой сделке относится связь.
	 *
	 * 	$found = $links->findByIds('leads', [
	 * 		10,
	 * 		11,
	 * 	]);
	 *
	 * Укажите список ID основных сущностей. Чтобы получить только связи с элементами каталога,
	 * передайте его ID в to_catalog_id.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'entity_id' => 10,
	 * 			'entity_type' => 'leads',
	 * 			'to_entity_id' => 20,
	 * 			'to_entity_type' => 'contacts',
	 * 			'metadata' => [
	 * 				'main_contact' => true,
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param string $entityType Тип основных сущностей, например 'leads', 'contacts', 'companies' или 'customers'.
	 * @param int[] $ids Список ID основных сущностей.
	 * @param array $filter Фильтр по связям. Передайте to_entity_id и to_entity_type вместе или укажите to_catalog_id.
	 * @return array[] Список связей. В каждой записи есть ID основной сущности (entity_id) и данные связанной сущности.
	 *                 Если список ID пустой или в ответе нет связей, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findByIds(string $entityType, array $ids, array $filter = []): array
	{
		// Для массового чтения API требует хотя бы один ID основной сущности.
		if ($ids === []) {
			return [];
		}

		// Передаём ID основных сущностей вместе с дополнительным фильтром по связям.
		$filter['entity_id'] = $ids;
		$query = http_build_query(['filter' => $filter], '', '&', PHP_QUERY_RFC3986);
		$response = $this->client->request('GET', '/api/v4/' . rawurlencode($entityType) . '/links?' . $query);

		return $response['_embedded']['links'] ?? [];
	}

	/**
	 * Привязывает сущности к одной основной сущности через POST /api/v4/{entity_type}/{entity_id}/link.
	 *
	 * Пример привязки двух контактов к сделке 10. ID сделки передаём вторым аргументом.
	 *
	 * 	$created = $links->link('leads', 10, [
	 * 		[
	 * 			'to_entity_type' => 'contacts',
	 * 			'to_entity_id' => 20,
	 * 		],
	 * 		[
	 * 			'to_entity_type' => 'contacts',
	 * 			'to_entity_id' => 21,
	 * 		],
	 * 	]);
	 *
	 * Для товара используйте to_entity_type = catalog_elements и metadata с catalog_id, quantity и при
	 * необходимости price_id. Чтобы сделать контакт главным, передайте is_main со значением true внутри metadata.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'entity_id' => 10,
	 * 			'entity_type' => 'leads',
	 * 			'to_entity_id' => 20,
	 * 			'to_entity_type' => 'contacts',
	 * 		],
	 * 		[
	 * 			'entity_id' => 10,
	 * 			'entity_type' => 'leads',
	 * 			'to_entity_id' => 21,
	 * 			'to_entity_type' => 'contacts',
	 * 		],
	 * 	]
	 *
	 * @param string $entityType Тип основной сущности, например 'leads'.
	 * @param int $entityId ID основной сущности.
	 * @param array $data Список связей. Для каждой укажите to_entity_id и to_entity_type.
	 *                    В metadata можно передать is_main для главного контакта или catalog_id для элемента списка.
	 * @return array[] Список созданных связей. Для главного контакта amoCRM возвращает metadata['main_contact'].
	 *                 Если передан пустой список, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function link(string $entityType, int $entityId, array $data): array
	{
		// Пропускаем пустой список и отправляем готовые данные связей в amoCRM.
		if ($data === []) {
			return [];
		}

		$path = '/api/v4/' . rawurlencode($entityType) . '/' . $entityId . '/link';
		$response = $this->client->request('POST', $path, $data);

		return $response['_embedded']['links'] ?? [];
	}

	/**
	 * Привязывает сущности к нескольким сущностям одного типа через POST /api/v4/{entity_type}/link.
	 *
	 * Пример привязки контакта 20 к сделке 10 и контакта 21 к сделке 11. ID сделки указываем в entity_id каждой записи.
	 *
	 * 	$created = $links->linkMany('leads', [
	 * 		[
	 * 			'entity_id' => 10,
	 * 			'to_entity_type' => 'contacts',
	 * 			'to_entity_id' => 20,
	 * 		],
	 * 		[
	 * 			'entity_id' => 11,
	 * 			'to_entity_type' => 'contacts',
	 * 			'to_entity_id' => 21,
	 * 		],
	 * 	]);
	 *
	 * В каждой записи entity_id задаёт основную сущность. Данные привязки задаются to_entity_id и
	 * to_entity_type, а metadata имеет тот же формат, что и в link().
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'entity_id' => 10,
	 * 			'entity_type' => 'leads',
	 * 			'to_entity_id' => 20,
	 * 			'to_entity_type' => 'contacts',
	 * 		],
	 * 		[
	 * 			'entity_id' => 11,
	 * 			'entity_type' => 'leads',
	 * 			'to_entity_id' => 21,
	 * 			'to_entity_type' => 'contacts',
	 * 		],
	 * 	]
	 *
	 * @param string $entityType Тип основных сущностей, например 'leads'.
	 * @param array $data Список связей. Для каждой укажите entity_id, to_entity_id и to_entity_type.
	 *                    Дополнительные параметры связи передаются в metadata.
	 * @return array[] Список созданных связей с ID основной и связанной сущности. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function linkMany(string $entityType, array $data): array
	{
		// Пропускаем пустой список и отправляем все связи в массовый метод API.
		if ($data === []) {
			return [];
		}

		$response = $this->client->request('POST', '/api/v4/' . rawurlencode($entityType) . '/link', $data);

		return $response['_embedded']['links'] ?? [];
	}

	/**
	 * Отвязывает сущности от одной основной сущности через POST /api/v4/{entity_type}/{entity_id}/unlink.
	 *
	 * Пример отвязки двух контактов от сделки 10
	 *
	 * 	$links->unlink('leads', 10, [
	 * 		[
	 * 			'to_entity_type' => 'contacts',
	 * 			'to_entity_id' => 20,
	 * 		],
	 * 		[
	 * 			'to_entity_type' => 'contacts',
	 * 			'to_entity_id' => 21,
	 * 		],
	 * 	]);
	 *
	 * Для отвязки элемента списка передайте to_entity_type = catalog_elements и metadata['catalog_id']. В
	 * metadata можно указать updated_by для действия от имени пользователя.
	 *
	 * Результат вызова
	 *
	 * HTTP 204 без тела. Метод возвращает void.
	 *
	 * @param string $entityType Тип основной сущности, например 'leads'.
	 * @param int $entityId ID основной сущности.
	 * @param array $data Список связей. Для каждой укажите to_entity_id и to_entity_type.
	 *                    Для элемента списка укажите metadata['catalog_id'].
	 * @return void При успешной отвязке API отвечает HTTP 204. Пустой список пропускается.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function unlink(string $entityType, int $entityId, array $data): void
	{
		// Отправляем только непустой список связей для отвязки.
		if ($data !== []) {
			$path = '/api/v4/' . rawurlencode($entityType) . '/' . $entityId . '/unlink';
			$this->client->request('POST', $path, $data);
		}
	}

	/**
	 * Отвязывает сущности от нескольких сущностей одного типа через POST /api/v4/{entity_type}/unlink.
	 *
	 * Пример отвязки контакта 20 от сделки 10 и контакта 21 от сделки 11
	 *
	 * 	$links->unlinkMany('leads', [
	 * 		[
	 * 			'entity_id' => 10,
	 * 			'to_entity_type' => 'contacts',
	 * 			'to_entity_id' => 20,
	 * 		],
	 * 		[
	 * 			'entity_id' => 11,
	 * 			'to_entity_type' => 'contacts',
	 * 			'to_entity_id' => 21,
	 * 		],
	 * 	]);
	 *
	 * Для отвязки элемента списка передайте to_entity_type = catalog_elements и metadata['catalog_id']. В
	 * metadata можно указать updated_by для действия от имени пользователя.
	 *
	 * Результат вызова
	 *
	 * HTTP 204 без тела. Метод возвращает void.
	 *
	 * @param string $entityType Тип основных сущностей, например 'leads'.
	 * @param array $data Список связей. Для каждой укажите entity_id, to_entity_id и to_entity_type.
	 *                    Для элемента списка укажите metadata['catalog_id'].
	 * @return void При успешной отвязке API отвечает HTTP 204. Пустой список пропускается.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function unlinkMany(string $entityType, array $data): void
	{
		// Отправляем только непустой список в массовый метод отвязки.
		if ($data !== []) {
			$this->client->request('POST', '/api/v4/' . rawurlencode($entityType) . '/unlink', $data);
		}
	}
}
