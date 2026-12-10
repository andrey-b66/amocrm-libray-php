<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/**
 * Работает с настройками дополнительных полей. Для создания, изменения и удаления нужны права администратора.
 *
 * Значения полей передаются в custom_fields_values при создании или обновлении самой сущности.
 *
 * 	$amocrm->leads()->update([
 * 		[
 * 			'id' => 123,
 * 			'custom_fields_values' => [
 * 				[
 * 					'field_id' => 14563,
 * 					'values' => [
 * 						[
 * 							'value' => 'Доставка курьером',
 * 						],
 * 					],
 * 				],
 * 			],
 * 		],
 * 	]);
 *
 * @see https://www.amocrm.ru/developers/content/crm_platform/custom-fields
 */
class CustomField
{
	private Client $client;
	private string $path;

	/**
	 * Принимает клиент amoCRM и путь сущности. Создаёт репозиторий её дополнительных полей.
	 *
	 *     $fields = new \Amocrm\Repository\CustomField($client, 'customers/segments');
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 * @param string $entity Путь сущности: leads, contacts, companies, customers, customers/segments или catalogs/{catalog_id}.
	 */
	public function __construct(Client $client, string $entity)
	{
		// Сохраняем клиент и общий путь запросов для выбранной сущности.
		$this->client = $client;
		$this->path = '/api/v4/' . $entity . '/custom_fields';
	}

	/**
	 * Получает страницу полей выбранной сущности.
	 *
	 * 	$list = $fields->getList([
	 * 		'page' => 1,
	 * 		'limit' => 25,
	 * 		'filter' => [
	 * 			'type' => [
	 * 				'text',
	 * 			],
	 * 		],
	 * 		'order' => [
	 * 			'sort' => 'asc',
	 * 		],
	 * 	]);
	 *
	 * filter['type'] — список типов. В примере запрашиваются текстовые поля, отсортированные по sort
	 * по возрастанию. limit по таблице GET-параметров — до 250.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 14563,
	 * 			'name' => 'Адрес доставки',
	 * 			'type' => 'text',
	 * 			'sort' => 100,
	 * 		],
	 * 	]
	 *
	 * @param array $params Параметры запроса page, limit, filter и order. В filter['type'] передаётся список типов полей.
	 *                      Для order доступны ключи sort и id со значениями asc и desc.
	 * @return array[] Список полей с id, name, type и другими настройками. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function getList(array $params = []): array
	{
		// Добавляем переданные параметры к пути запроса.
		$path = $this->path;
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		// Извлекаем список полей из ответа amoCRM.
		$response = $this->client->request('GET', $path);

		return $response['_embedded']['custom_fields'] ?? [];
	}

	/**
	 * Получает настройки одного поля по его ID.
	 *
	 *     $field = $fields->findById(14563);
	 *
	 * $id — ID настройки поля, например из списка getList(). Поля ответа зависят от типа поля и сущности.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 14563,
	 * 		'name' => 'Адрес доставки',
	 * 		'type' => 'text',
	 * 		'sort' => 100,
	 * 	]
	 *
	 * @param int $id ID дополнительного поля.
	 * @return array Настройки поля, включая id, name и type. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(int $id): array
	{
		return $this->client->request('GET', $this->path . '/' . $id);
	}

	/**
	 * Создаёт одно или несколько дополнительных полей одним запросом.
	 *
	 * 	$created = $fields->create([
	 * 		[
	 * 			'name' => 'Комментарий к доставке',
	 * 			'type' => 'text',
	 * 		],
	 * 		[
	 * 			'name' => 'Количество коробок',
	 * 			'type' => 'numeric',
	 * 		],
	 * 	]);
	 *
	 * Пример создания поля с выбором из двух вариантов
	 *
	 * 	$select = $fields->create([
	 * 		[
	 * 			'name' => 'Доставка',
	 * 			'type' => 'select',
	 * 			'enums' => [
	 * 				[
	 * 					'value' => 'Самовывоз',
	 * 					'sort' => 10,
	 * 				],
	 * 				[
	 * 					'value' => 'Курьер',
	 * 					'sort' => 20,
	 * 				],
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * Кроме name и type можно указать code, sort, request_id и доступные для выбранной сущности настройки.
	 * Выше показано, как передать варианты select в enums.
	 * group_id — строковый ID группы у сделок, контактов, компаний и покупателей.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 14563,
	 * 			'name' => 'Комментарий к доставке',
	 * 			'type' => 'text',
	 * 		],
	 * 		[
	 * 			'id' => 12575,
	 * 			'name' => 'Количество коробок',
	 * 			'type' => 'numeric',
	 * 		],
	 * 	]
	 *
	 * @param array $data Список полей. Для каждого обязательны name и type. Дополнительные настройки зависят от типа.
	 *                    Для select, multiselect и radiobutton передайте варианты в enums. В ответе amoCRM добавит
	 *                    каждому варианту ID, который затем можно передавать как enum_id при заполнении поля.
	 * @return array[] Созданные поля с их ID и настройками. При ответе без списка возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		// Отправляем список полей и извлекаем созданные поля из ответа.
		$response = $this->client->request('POST', $this->path, $data);

		return $response['_embedded']['custom_fields'] ?? [];
	}

	/**
	 * Обновляет настройки одного или нескольких полей одним запросом.
	 *
	 * 	$updated = $fields->update([
	 * 		[
	 * 			'id' => 14563,
	 * 			'name' => 'Адрес доставки',
	 * 		],
	 * 		[
	 * 			'id' => 12575,
	 * 			'name' => 'Количество мест',
	 * 		],
	 * 	]);
	 *
	 * Передавайте в каждой записи id и name. Для полей со списком вариантов варианты передаются в enums, а
	 * настройки каталога — через settings, is_visible и is_required.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 14563,
	 * 			'name' => 'Адрес доставки',
	 * 			'type' => 'text',
	 * 		],
	 * 		[
	 * 			'id' => 12575,
	 * 			'name' => 'Количество мест',
	 * 			'type' => 'numeric',
	 * 		],
	 * 	]
	 *
	 * @param array $data Список полей. В каждой записи укажите id и настройки, которые передаёте в API.
	 * @return array[] Обновлённые поля с их настройками. При ответе без списка возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(array $data): array
	{
		// Отправляем список изменений и извлекаем обновлённые поля из ответа.
		$response = $this->client->request('PATCH', $this->path, $data);

		return $response['_embedded']['custom_fields'] ?? [];
	}

	/**
	 * Обновляет настройки одного поля по его ID.
	 *
	 * 	$updated = $fields->updateById(14563, [
	 * 		'name' => 'Адрес доставки',
	 * 		'sort' => 100,
	 * 	]);
	 *
	 * Здесь $data — поля одной записи. Передайте name и нужные настройки вида sort, code, group_id или enums в
	 * зависимости от типа поля.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 14563,
	 * 		'name' => 'Адрес доставки',
	 * 		'type' => 'text',
	 * 		'sort' => 100,
	 * 	]
	 *
	 * @param int $id ID дополнительного поля.
	 * @param array $data Настройки одного поля, например name и sort.
	 * @return array Настройки обновлённого поля. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function updateById(int $id, array $data): array
	{
		return $this->client->request('PATCH', $this->path . '/' . $id, $data);
	}

	/**
	 * Удаляет одно дополнительное поле и все его сохранённые значения.
	 *
	 *     $fields->delete(14563);
	 *
	 * $id — ID настройки поля. Вместе с полем amoCRM удалит сохранённые значения этого поля из карточек.
	 *
	 * Результат вызова
	 *
	 * HTTP 204 без тела. Метод возвращает void.
	 *
	 * @param int $id ID удаляемого поля.
	 * @return void При успешном удалении amoCRM возвращает HTTP 204 без тела ответа.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function delete(int $id): void
	{
		$this->client->request('DELETE', $this->path . '/' . $id);
	}
}
