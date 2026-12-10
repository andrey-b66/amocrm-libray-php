<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/**
 * Работает с группами дополнительных полей. Для создания, изменения и удаления нужны права администратора.
 *
 * @see https://www.amocrm.ru/developers/content/crm_platform/custom-fields
 */
class CustomFieldGroup
{
	private Client $client;
	private string $path;

	/**
	 * Принимает клиент amoCRM и путь сущности. Создаёт репозиторий её групп дополнительных полей.
	 *
	 *     $groups = new \Amocrm\Repository\CustomFieldGroup($client, 'leads');
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 * @param string $entity Путь сущности: leads, contacts, companies или customers.
	 */
	public function __construct(Client $client, string $entity)
	{
		// Сохраняем клиент и общий путь запросов для выбранной сущности.
		$this->client = $client;
		$this->path = '/api/v4/' . $entity . '/custom_fields/groups';
	}

	/**
	 * Получает список групп дополнительных полей выбранной сущности.
	 *
	 *     $list = $groups->getList();
	 *
	 * Вызов без аргументов.
	 *
	 * Метод вызывается без аргументов. Тип сущности задаётся в customFieldGroups('leads') при создании
	 * репозитория.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 'leads_29741591099841',
	 * 			'name' => 'Доставка',
	 * 			'sort' => 4,
	 * 			'entity_type' => 'leads',
	 * 			'is_predefined' => false,
	 * 			'type' => 'custom_field_group',
	 * 		],
	 * 	]
	 *
	 * @return array[] Список групп с id, name, sort и типом группы. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function getList(): array
	{
		// Извлекаем список групп из ответа amoCRM.
		$response = $this->client->request('GET', $this->path);

		return $response['_embedded']['custom_field_groups'] ?? [];
	}

	/**
	 * Получает одну группу дополнительных полей по её ID.
	 *
	 *     $group = $groups->findById('leads_29741591099841');
	 *
	 * Передавайте строковый ID целиком, включая префикс сущности, если он есть.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 'leads_29741591099841',
	 * 		'name' => 'Доставка',
	 * 		'sort' => 4,
	 * 		'entity_type' => 'leads',
	 * 		'is_predefined' => false,
	 * 		'type' => 'custom_field_group',
	 * 	]
	 *
	 * @param string $id Строковый ID группы полей.
	 * @return array Данные группы, включая id, name и sort. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(string $id): array
	{
		return $this->client->request('GET', $this->path . '/' . rawurlencode($id));
	}

	/**
	 * Создаёт одну или несколько групп дополнительных полей одним запросом.
	 *
	 * 	$created = $groups->create([
	 * 		[
	 * 			'name' => 'Доставка',
	 * 			'sort' => 4,
	 * 		],
	 * 		[
	 * 			'name' => 'Оплата',
	 * 			'sort' => 5,
	 * 		],
	 * 	]);
	 *
	 * Каждой записи нужны name (строка) и sort (целое число). request_id можно передать для сопоставления
	 * результатов.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 'leads_29741591099841',
	 * 			'name' => 'Доставка',
	 * 			'sort' => 4,
	 * 		],
	 * 		[
	 * 			'id' => 'leads_29741591099842',
	 * 			'name' => 'Оплата',
	 * 			'sort' => 5,
	 * 		],
	 * 	]
	 *
	 * @param array $data Список групп. Для каждой обязательны name и sort. При необходимости передайте request_id.
	 * @return array[] Созданные группы с их ID, названиями и настройками. При ответе без списка возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		// Отправляем список групп и извлекаем созданные группы из ответа.
		$response = $this->client->request('POST', $this->path, $data);

		return $response['_embedded']['custom_field_groups'] ?? [];
	}

	/**
	 * Обновляет одну группу дополнительных полей по её ID.
	 *
	 * 	$updated = $groups->update('leads_29741591099841', [
	 * 		'sort' => 6,
	 * 		'fields' => [
	 * 			14563,
	 * 			12575,
	 * 		],
	 * 	]);
	 *
	 * В fields передавайте список целых ID переносимых полей. ID группы передаётся строкой.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 'leads_29741591099841',
	 * 		'name' => 'Доставка',
	 * 		'sort' => 6,
	 * 		'entity_type' => 'leads',
	 * 		'is_predefined' => false,
	 * 		'type' => 'custom_field_group',
	 * 	]
	 *
	 * @param string $id Строковый ID группы полей.
	 * @param array $data Передайте хотя бы одно из полей name, sort или fields. В fields укажите ID полей для переноса в группу.
	 * @return array Данные обновлённой группы. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(string $id, array $data): array
	{
		return $this->client->request('PATCH', $this->path . '/' . rawurlencode($id), $data);
	}

	/**
	 * Удаляет одну группу дополнительных полей. Предустановленные группы удалить нельзя.
	 *
	 *     $groups->delete('leads_29741591099841');
	 *
	 * Передавайте строковый ID группы. Признак is_predefined из findById() показывает, предустановлена ли
	 * группа.
	 *
	 * Результат вызова
	 *
	 * HTTP 204 без тела. Метод возвращает void.
	 *
	 * @param string $id Строковый ID удаляемой группы.
	 * @return void При успешном удалении amoCRM возвращает HTTP 204 без тела ответа.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function delete(string $id): void
	{
		$this->client->request('DELETE', $this->path . '/' . rawurlencode($id));
	}
}
