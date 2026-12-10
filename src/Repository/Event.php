<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/** @see https://www.amocrm.ru/developers/content/crm_platform/events-and-notes */
class Event
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий событий.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $events = new \Amocrm\Repository\Event($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Получает одну страницу событий через GET /api/v4/events, до 100 событий на странице.
	 *
	 * Пример получения событий сделки 10 вместе с её названием
	 *
	 * 	$page = $events->findByFilter([
	 * 		'filter' => [
	 * 			'entity' => 'lead',
	 * 			'entity_id' => [
	 * 				10,
	 * 			],
	 * 		],
	 * 		'with' => 'lead_name',
	 * 		'limit' => 25,
	 * 	]);
	 *
	 * filter поддерживает id, created_at (Unix Timestamp или диапазон), created_by, entity, entity_id, type,
	 * value_before и value_after. Для created_by и entity_id указывайте до 10 ID. Допустимые типы сущностей
	 * включают lead, contact, company, customer, task и catalog_{ID}.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => '01k00000000000000000000000',
	 * 			'type' => 'lead_added',
	 * 			'entity_id' => 10,
	 * 			'entity_type' => 'lead',
	 * 			'value_before' => [],
	 * 			'value_after' => [],
	 * 		],
	 * 	]
	 *
	 * @param array $params Параметры API, например page, limit, with и filter. Для filter['entity_id'] нужны
	 *                      один тип в filter['entity'] и до 10 ID. Для событий сделки тип указывается как lead.
	 * @return array[] Список событий с id, type и данными об изменениях. Если в ответе нет списка, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findByFilter(array $params = []): array
	{
		// Собираем путь со строкой запроса из переданных параметров.
		$path = '/api/v4/events';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['events'] ?? [];
	}

	/**
	 * Получает одно событие через GET /api/v4/events/{id}.
	 *
	 * Пример получения события по его строковому ID
	 *
	 *     $event = $events->findById('01k00000000000000000000000');
	 *
	 * Например, with = 'lead_name' запрашивает название сделки, связанной с событием. Набор ключей в
	 * value_before и value_after зависит от type.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => '01k00000000000000000000000',
	 * 		'type' => 'lead_added',
	 * 		'entity_id' => 10,
	 * 		'entity_type' => 'lead',
	 * 		'value_before' => [],
	 * 		'value_after' => [],
	 * 	]
	 *
	 * @param string $id Строковый ID события из ответа amoCRM.
	 * @param string $with Названия дополнительных данных через запятую.
	 * @return array Данные одного события, например id, type, value_before и value_after. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(string $id, string $with = ''): array
	{
		// Добавляем with к пути события, если запрошены дополнительные данные.
		$path = '/api/v4/events/' . rawurlencode($id);

		if ($with !== '') {
			$path .= '?with=' . rawurlencode($with);
		}

		return $this->client->request('GET', $path);
	}

	/**
	 * Получает справочник типов событий через GET /api/v4/events/types.
	 *
	 * Пример получения типов событий с русскими названиями
	 *
	 *     $types = $events->findTypes('ru');
	 *
	 * $languageCode меняет только язык названий. key подходит для filter['type'] в findByFilter().
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'key' => 'lead_added',
	 * 			'type' => 1,
	 * 			'lang' => 'Новая сделка',
	 * 		],
	 * 	]
	 *
	 * @param string $languageCode Код языка en, es, ru или pt. Пустая строка означает язык текущего пользователя.
	 * @return array[] Список типов событий с кодом (key), ID (type) и названием (lang). Пустой ответ возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findTypes(string $languageCode = ''): array
	{
		// Добавляем язык названий типов событий, если он передан.
		$path = '/api/v4/events/types';

		if ($languageCode !== '') {
			$path .= '?language_code=' . rawurlencode($languageCode);
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['events_types'] ?? [];
	}
}
