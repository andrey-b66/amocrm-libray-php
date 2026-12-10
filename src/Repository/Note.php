<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/** @see https://www.amocrm.ru/developers/content/crm_platform/events-and-notes */
class Note
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий примечаний.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $notes = new \Amocrm\Repository\Note($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Получает одну страницу примечаний по типу сущности или по ID родительской сущности.
	 *
	 * Пример получения текстовых примечаний сделки 10 с признаком закрепления
	 *
	 * 	$page = $notes->findByFilter('leads', [
	 * 		'filter' => [
	 * 			'note_type' => [
	 * 				'common',
	 * 			],
	 * 		],
	 * 		'with' => 'is_pinned',
	 * 	], 10);
	 *
	 * filter поддерживает id, entity_id, note_type и updated_at (Unix Timestamp или диапазон). with =>
	 * 'is_pinned' добавляет признак закрепления. При переданном $entityId маршрут уже ограничен конкретной
	 * карточкой.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'entity_id' => 10,
	 * 			'note_type' => 'common',
	 * 			'params' => [
	 * 				'text' => 'Первый звонок',
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param string $entityType Тип сущности, например 'leads', 'contacts', 'companies' или 'customers'.
	 * @param array $params Параметры API, например page, limit (до 250), filter, order или with.
	 * @param int|null $entityId ID родительской сущности. Если не указан, поиск идёт по всему типу сущностей.
	 * @return array[] Список примечаний на запрошенной странице. Если в ответе нет списка, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findByFilter(string $entityType, array $params = [], ?int $entityId = null): array
	{
		// Выбираем путь к примечаниям всего типа или одной родительской сущности.
		$path = '/api/v4/' . rawurlencode($entityType);

		if ($entityId !== null) {
			$path .= '/' . $entityId;
		}

		// Добавляем параметры поиска к пути примечаний.
		$path .= '/notes';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['notes'] ?? [];
	}

	/**
	 * Получает одно примечание по его ID.
	 *
	 * Пример получения примечания 20 к сделке 10 с признаком закрепления
	 *
	 *     $note = $notes->findById('leads', 20, 'is_pinned', 10);
	 *
	 * $id — ID примечания. $entityId — ID карточки, если используете вложенный маршрут. Передайте пустую
	 * строку в $with, если нужен вложенный маршрут без признака закрепления.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 20,
	 * 		'entity_id' => 10,
	 * 		'note_type' => 'common',
	 * 		'params' => [
	 * 			'text' => 'Первый звонок',
	 * 		],
	 * 		'is_pinned' => true,
	 * 	]
	 *
	 * @param string $entityType Тип сущности, например 'leads', 'contacts' или 'companies'.
	 * @param int $id ID примечания.
	 * @param string $with Значение is_pinned добавляет признак закрепления в ответ.
	 * @param int|null $entityId ID родительской сущности для поиска в её примечаниях.
	 * @return array Данные одного примечания, например id, entity_id, note_type и params. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(string $entityType, int $id, string $with = '', ?int $entityId = null): array
	{
		// Собираем путь к примечанию с ID родительской сущности, если он передан.
		$path = '/api/v4/' . rawurlencode($entityType);

		if ($entityId !== null) {
			$path .= '/' . $entityId;
		}

		// Добавляем with к пути примечания, если запрошены дополнительные данные.
		$path .= '/notes/' . $id;

		if ($with !== '') {
			$path .= '?with=' . rawurlencode($with);
		}

		return $this->client->request('GET', $path);
	}

	/**
	 * Создаёт примечания через POST /api/v4/{entity_type}/notes или по пути родительской сущности.
	 * Отправляет до 250 примечаний за запрос. При ошибке предыдущие порции могут быть записаны.
	 *
	 * Пример добавления текстового примечания к сделке 10
	 *
	 * 	$created = $notes->create('leads', [
	 * 		[
	 * 			'note_type' => 'common',
	 * 			'params' => [
	 * 				'text' => 'Клиент попросил перезвонить',
	 * 			],
	 * 		],
	 * 	], 10);
	 *
	 * Для common передайте текст примечания в params['text']. Структура params у других типов
	 * отличается. Для общего маршрута укажите entity_id в каждой записи. Для вложенного маршрута можно
	 * передать ID карточки один раз третьим аргументом.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'entity_id' => 10,
	 * 			'request_id' => '0',
	 * 		],
	 * 	]
	 *
	 * @param string $entityType Тип сущности, например 'leads', 'contacts' или 'companies'.
	 * @param array $data Список примечаний с note_type и params. Для общего пути укажите entity_id в каждой записи.
	 * @param int|null $entityId ID родительской сущности при добавлении всех примечаний в одну карточку.
	 * @return array[] Список результатов создания с id, entity_id и request_id. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(string $entityType, array $data, ?int $entityId = null): array
	{
		// Выбираем путь для создания примечаний в одной или нескольких карточках.
		$path = '/api/v4/' . rawurlencode($entityType);

		if ($entityId !== null) {
			$path .= '/' . $entityId;
		}

		// Отправляем порции и собираем результаты создания из ответов API.
		$path .= '/notes';
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('POST', $path, $batch);

			foreach ($response['_embedded']['notes'] ?? [] as $note) {
				$result[] = $note;
			}
		}

		return $result;
	}

	/**
	 * Обновляет примечания через PATCH /api/v4/{entity_type}/notes или по пути родительской сущности.
	 * Отправляет до 250 примечаний за запрос. При ошибке предыдущие порции могут быть записаны.
	 *
	 * Пример изменения текста примечания 20 к сделке 10
	 *
	 * 	$updated = $notes->update('leads', [
	 * 		[
	 * 			'id' => 20,
	 * 			'note_type' => 'common',
	 * 			'params' => [
	 * 				'text' => 'Перезвонить завтра',
	 * 			],
	 * 		],
	 * 	], 10);
	 *
	 * Передайте список с id примечаний. При работе с общим маршрутом в каждой записи укажите entity_id. Для
	 * common новый текст передавайте в params['text'].
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 20,
	 * 			'entity_id' => 10,
	 * 			'updated_at' => 1796803200,
	 * 		],
	 * 	]
	 *
	 * @param string $entityType Тип сущности, например 'leads', 'contacts' или 'companies'.
	 * @param array $data Список примечаний с id, note_type и params в формате API.
	 * @param int|null $entityId ID родительской сущности при обновлении примечаний одной карточки.
	 * @return array[] Список результатов обновления с id, entity_id и updated_at. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(string $entityType, array $data, ?int $entityId = null): array
	{
		// Выбираем путь для обновления примечаний в одной или нескольких карточках.
		$path = '/api/v4/' . rawurlencode($entityType);

		if ($entityId !== null) {
			$path .= '/' . $entityId;
		}

		// Отправляем порции и собираем результаты обновления из ответов API.
		$path .= '/notes';
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('PATCH', $path, $batch);

			foreach ($response['_embedded']['notes'] ?? [] as $note) {
				$result[] = $note;
			}
		}

		return $result;
	}

	/**
	 * Обновляет одно примечание через PATCH /api/v4/{entity_type}/{entity_id}/notes/{id}.
	 *
	 * Пример изменения текста примечания 20 к сделке 10
	 *
	 * 	$updated = $notes->updateById('leads', 10, 20, [
	 * 		'note_type' => 'common',
	 * 		'params' => [
	 * 			'text' => 'Клиент попросил написать на почту',
	 * 		],
	 * 	]);
	 *
	 * $data — ассоциативный массив полей одного примечания. В примере меняется текст примечания типа common.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 20,
	 * 		'entity_id' => 10,
	 * 		'updated_at' => 1796803200,
	 * 	]
	 *
	 * @param string $entityType Тип родительской сущности, например 'leads'.
	 * @param int $entityId ID родительской сущности.
	 * @param int $id ID примечания.
	 * @param array $data Поля одного примечания, например note_type и params.
	 * @return array Данные обновлённого примечания из ответа API. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function updateById(string $entityType, int $entityId, int $id, array $data): array
	{
		// Отправляем поля примечания по адресу, в котором указаны оба ID.
		$path = '/api/v4/' . rawurlencode($entityType) . '/' . $entityId . '/notes/' . $id;

		return $this->client->request('PATCH', $path, $data);
	}

	/**
	 * Закрепляет примечание через POST /api/v4/{entity_type}/notes/{id}/pin.
	 *
	 * Пример закрепления примечания 20 у сделки
	 *
	 *     $notes->pin('leads', 20);
	 *
	 * $id относится к примечанию, а $entityType — к типу карточки (например leads).
	 *
	 * Результат вызова
	 *
	 * HTTP 204 без тела. Метод возвращает void.
	 *
	 * @param string $entityType Тип родительской сущности, например 'leads'.
	 * @param int $id ID примечания.
	 * @return void При успешном закреплении amoCRM возвращает HTTP 204 без тела ответа.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function pin(string $entityType, int $id): void
	{
		$this->client->request('POST', '/api/v4/' . rawurlencode($entityType) . '/notes/' . $id . '/pin');
	}

	/**
	 * Открепляет примечание через POST /api/v4/{entity_type}/notes/{id}/unpin.
	 *
	 * Пример открепления примечания 20 у сделки
	 *
	 *     $notes->unpin('leads', 20);
	 *
	 * $id относится к примечанию, а $entityType — к типу карточки (например leads).
	 *
	 * Результат вызова
	 *
	 * HTTP 204 без тела. Метод возвращает void.
	 *
	 * @param string $entityType Тип родительской сущности, например 'leads'.
	 * @param int $id ID примечания.
	 * @return void При успешном откреплении amoCRM возвращает HTTP 204 без тела ответа.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function unpin(string $entityType, int $id): void
	{
		$this->client->request('POST', '/api/v4/' . rawurlencode($entityType) . '/notes/' . $id . '/unpin');
	}
}
