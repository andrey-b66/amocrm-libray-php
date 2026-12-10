<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/**
 * Сегменты используются в режиме динамической сегментации. Покупатель может состоять в нескольких сегментах.
 * Для создания, изменения и удаления нужны права администратора.
 *
 * @see https://www.amocrm.ru/developers/content/crm_platform/customers-statuses-api
 */
class CustomerSegment
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM и создаёт репозиторий сегментов покупателей.
	 *
	 *     $segments = new \Amocrm\Repository\CustomerSegment($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Получает страницу сегментов через GET /api/v4/customers/segments.
	 *
	 * 	$list = $segments->getList([
	 * 		'page' => 1,
	 * 		'limit' => 50,
	 * 	]);
	 *
	 * page — номер страницы, limit — её размер. Поле customers_count содержит число покупателей в сегменте.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 17,
	 * 			'name' => 'Постоянные покупатели',
	 * 			'color' => 'ae003f',
	 * 			'customers_count' => 0,
	 * 			'custom_fields_values' => null,
	 * 		],
	 * 	]
	 *
	 * @param array $params Параметры запроса, например page и limit.
	 * @return array[] Список сегментов с ID, названием и количеством покупателей. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function getList(array $params = []): array
	{
		// Собираем путь и добавляем переданные параметры запроса.
		$path = '/api/v4/customers/segments';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		// Извлекаем список сегментов из ответа amoCRM.
		$response = $this->client->request('GET', $path);

		return $response['_embedded']['segments'] ?? [];
	}

	/**
	 * Получает один сегмент через GET /api/v4/customers/segments/{id}.
	 *
	 *     $segment = $segments->findById(17);
	 *
	 * $id — ID сегмента, например из результата getList().
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 17,
	 * 		'name' => 'Постоянные покупатели',
	 * 		'color' => 'ae003f',
	 * 		'customers_count' => 0,
	 * 		'custom_fields_values' => null,
	 * 	]
	 *
	 * @param int $id ID сегмента покупателей.
	 * @return array Данные сегмента, включая ID, название, количество покупателей и значения дополнительных полей.
	 *               При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке API, в том числе HTTP 422, если сегментация выключена.
	 */
	public function findById(int $id): array
	{
		return $this->client->request('GET', '/api/v4/customers/segments/' . $id);
	}

	/**
	 * Создаёт один сегмент через POST /api/v4/customers/segments.
	 *
	 * 	$created = $segments->create([
	 * 		'name' => 'Постоянные покупатели',
	 * 		'color' => 'ae003f',
	 * 	]);
	 *
	 * name обязателен. Для color используйте код из палитры сегментов без #. В available_products_price_types
	 * передайте список ID полей типа «Цена», например [14563].
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 17,
	 * 		'name' => 'Постоянные покупатели',
	 * 		'color' => 'ae003f',
	 * 		'customers_count' => 0,
	 * 		'custom_fields_values' => null,
	 * 	]
	 *
	 * @param array $data Поля одного сегмента. Обязательно name. Можно передать color, custom_fields_values
	 *                    и available_products_price_types со списком ID полей каталогов типа «Цена».
	 * @return array Данные созданного сегмента, включая его ID. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		return $this->client->request('POST', '/api/v4/customers/segments', $data);
	}

	/**
	 * Обновляет один сегмент через PATCH /api/v4/customers/segments/{id}.
	 *
	 * 	$updated = $segments->update(17, [
	 * 		'name' => 'Активные покупатели',
	 * 	]);
	 *
	 * Для одного сегмента укажите одно или несколько изменяемых полей.
	 *
	 * Пример обновления значения дополнительного поля
	 *
	 * 	$updated = $segments->update(17, [
	 * 		'custom_fields_values' => [
	 * 			[
	 * 				'field_id' => 14563,
	 * 				'values' => [
	 * 					[
	 * 						'value' => 'VIP',
	 * 					],
	 * 				],
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 17,
	 * 		'name' => 'Активные покупатели',
	 * 		'color' => 'ae003f',
	 * 		'customers_count' => 0,
	 * 		'custom_fields_values' => null,
	 * 	]
	 *
	 * @param int $id ID сегмента покупателей.
	 * @param array $data Поля сегмента name, color, custom_fields_values или available_products_price_types.
	 *                    Передайте хотя бы одно поле. Можно добавить request_id.
	 * @return array Данные обновлённого сегмента. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(int $id, array $data): array
	{
		return $this->client->request('PATCH', '/api/v4/customers/segments/' . $id, $data);
	}

	/**
	 * Удаляет один сегмент через DELETE /api/v4/customers/segments/{id}.
	 *
	 *     $segments->delete(17);
	 *
	 * $id — ID сегмента, который возвращают getList() и findById().
	 *
	 * Результат вызова
	 *
	 * HTTP 204 без тела. Метод возвращает void.
	 *
	 * @param int $id ID удаляемого сегмента.
	 * @return void При успешном удалении amoCRM возвращает HTTP 204 без тела ответа.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function delete(int $id): void
	{
		$this->client->request('DELETE', '/api/v4/customers/segments/' . $id);
	}
}
