<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/**
 * Статусы используются в режиме периодических покупок. В аккаунте может быть до 30 статусов, включая системные.
 * Для создания, изменения и удаления нужны права администратора.
 *
 * @see https://www.amocrm.ru/developers/content/crm_platform/customers-statuses-api
 */
class CustomerStatus
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM и создаёт репозиторий статусов покупателей.
	 *
	 *     $statuses = new \Amocrm\Repository\CustomerStatus($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Получает список статусов через GET /api/v4/customers/statuses.
	 *
	 *     $list = $statuses->getList();
	 *
	 * Вызов без аргументов.
	 *
	 * Метод вызывается без аргументов. Статусы доступны в режиме periodicity.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 5649280,
	 * 			'name' => 'Первый заказ',
	 * 			'sort' => 100,
	 * 			'color' => '#fffeb2',
	 * 			'is_default' => false,
	 * 			'conditions' => [],
	 * 		],
	 * 	]
	 *
	 * @return array[] Список статусов с ID, названием, порядком и условиями перехода. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке API, в том числе HTTP 422, если режим периодических покупок выключен.
	 */
	public function getList(): array
	{
		// Извлекаем список статусов из ответа amoCRM.
		$response = $this->client->request('GET', '/api/v4/customers/statuses');

		return $response['_embedded']['statuses'] ?? [];
	}

	/**
	 * Получает один статус через GET /api/v4/customers/statuses/{id}.
	 *
	 *     $status = $statuses->findById(5649280);
	 *
	 * is_default отмечает системный статус, conditions содержит настроенные правила перехода.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 5649280,
	 * 		'name' => 'Первый заказ',
	 * 		'sort' => 100,
	 * 		'color' => '#fffeb2',
	 * 		'is_default' => false,
	 * 		'conditions' => [],
	 * 	]
	 *
	 * @param int $id ID статуса покупателя.
	 * @return array Данные статуса, включая ID, название, цвет и условия перехода. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(int $id): array
	{
		return $this->client->request('GET', '/api/v4/customers/statuses/' . $id);
	}

	/**
	 * Создаёт один или несколько статусов одним запросом POST /api/v4/customers/statuses.
	 *
	 * 	$created = $statuses->create([
	 * 		[
	 * 			'name' => 'Первый заказ',
	 * 			'sort' => 100,
	 * 			'request_id' => 'first',
	 * 		],
	 * 		[
	 * 			'name' => 'Повторный заказ',
	 * 			'sort' => 200,
	 * 			'color' => '#fffeb2',
	 * 		],
	 * 	]);
	 *
	 * В каждой записи укажите name и sort. Для color передавайте шестнадцатеричное значение с # из палитры
	 * статусов покупателей.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 5649280,
	 * 			'request_id' => 'first',
	 * 		],
	 * 		[
	 * 			'id' => 5649283,
	 * 			'request_id' => '1',
	 * 		],
	 * 	]
	 *
	 * @param array $data Список статусов. Для каждого обязательны name и sort. Можно передать color и request_id.
	 * @return array[] Список созданных статусов с id и request_id. Без переданного request_id API вернёт индекс в списке строкой.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		// Отправляем список статусов и извлекаем созданные записи из ответа.
		$response = $this->client->request('POST', '/api/v4/customers/statuses', $data);

		return $response['_embedded']['statuses'] ?? [];
	}

	/**
	 * Обновляет один статус через PATCH /api/v4/customers/statuses/{id}.
	 *
	 * 	$updated = $statuses->update(5649280, [
	 * 		'name' => 'Новый заказ',
	 * 		'color' => '#c1e0ff',
	 * 	]);
	 *
	 * При обновлении можно передать name, sort и color. Строковый request_id позволяет сопоставить ответ с
	 * запросом.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 5649280,
	 * 		'name' => 'Новый заказ',
	 * 		'sort' => 100,
	 * 		'color' => '#c1e0ff',
	 * 		'is_default' => false,
	 * 		'conditions' => [],
	 * 	]
	 *
	 * @param int $id ID статуса покупателя.
	 * @param array $data Поля статуса name, sort или color. Передайте хотя бы одно поле. Можно добавить request_id.
	 * @return array Данные обновлённого статуса. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(int $id, array $data): array
	{
		return $this->client->request('PATCH', '/api/v4/customers/statuses/' . $id, $data);
	}

	/**
	 * Удаляет один статус через DELETE /api/v4/customers/statuses/{id}.
	 * Системные статусы удалить нельзя. Покупатели из удалённого статуса со временем перейдут в другие по условиям перехода.
	 *
	 *     $statuses->delete(5649280);
	 *
	 * Передайте ID пользовательского статуса. is_default из findById() показывает, системный ли он.
	 *
	 * Результат вызова
	 *
	 * HTTP 204 без тела. Метод возвращает void.
	 *
	 * @param int $id ID удаляемого статуса.
	 * @return void При успешном удалении amoCRM возвращает HTTP 204 без тела ответа.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function delete(int $id): void
	{
		$this->client->request('DELETE', '/api/v4/customers/statuses/' . $id);
	}
}
