<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/** @see https://www.amocrm.ru/developers/content/crm_platform/tasks-api */
class Task
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий задач для этого клиента.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $tasks = new \Amocrm\Repository\Task($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Создаёт задачи через POST /api/v4/tasks, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример создания задачи по сделке 10 со сроком выполнения через час
	 *
	 * 	$created = $tasks->create([
	 * 		[
	 * 			'text' => 'Перезвонить клиенту',
	 * 			'complete_till' => time() + 3600,
	 * 			'entity_type' => 'leads',
	 * 			'entity_id' => 10,
	 * 		],
	 * 	]);
	 *
	 * text — описание, complete_till — срок в секундах Unix, task_type_id — ID типа задачи,
	 * responsible_user_id — ID ответственного. По умолчанию задача назначается текущему пользователю.
	 * Для привязки передайте entity_id и entity_type, например leads. duration задаётся в секундах.
	 * request_id (строка) позволяет сопоставить результат с записью запроса.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 40,
	 * 			'request_id' => '0',
	 * 		],
	 * 	]
	 *
	 * @param array $data Список задач. В каждой задаче обязательны text и complete_till (Unix-время в секундах).
	 *                    Для привязки к сделке, контакту, компании или покупателю передайте entity_type и entity_id.
	 * @return array[] Список результатов создания с ID задачи (id) и request_id.
	 *                 Если request_id не передан, amoCRM вернёт порядковый номер записи. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		// Отправляем порции и собираем результаты создания из ответов API.
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('POST', '/api/v4/tasks', $batch);

			foreach ($response['_embedded']['tasks'] ?? [] as $record) {
				$result[] = $record;
			}
		}

		return $result;
	}

	/**
	 * Получает задачу через GET /api/v4/tasks/{id}.
	 *
	 * Пример получения одной задачи по её ID
	 *
	 *     $task = $tasks->findById(40);
	 *
	 * ID задачи берётся из результата создания или списка задач.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 40,
	 * 		'text' => 'Перезвонить',
	 * 		'complete_till' => 1796803200,
	 * 		'is_completed' => false,
	 * 	]
	 *
	 * @param int $id ID задачи в amoCRM.
	 * @return array Данные одной задачи, например id, text, complete_till и is_completed. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(int $id): array
	{
		return $this->client->request('GET', '/api/v4/tasks/' . $id);
	}

	/**
	 * Получает задачи через GET /api/v4/tasks с filter[id], до 25 ID за запрос.
	 *
	 * Пример получения задач 40 и 41 одним вызовом
	 *
	 * 	$found = $tasks->findByIds([
	 * 		40,
	 * 		41,
	 * 	]);
	 *
	 * Передавайте плоский список целых ID. Дубликаты убираются, запросы выполняются порциями по 25 ID.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 40,
	 * 			'text' => 'Перезвонить',
	 * 			'complete_till' => 1796803200,
	 * 			'is_completed' => false,
	 * 		],
	 * 	]
	 *
	 * @param int[] $ids Список ID задач.
	 * @return array[] Список найденных задач без повторов, в порядке ответов amoCRM.
	 *                 Если ни одна задача не найдена или список ID пустой, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findByIds(array $ids): array
	{
		// Убираем повторяющиеся ID перед запросами и готовим список ожидаемых задач.
		$ids = array_unique($ids);
		$pendingIds = array_fill_keys($ids, true);
		$result = [];

		foreach (array_chunk($ids, 25) as $chunk) {
			// Запрашиваем задачи по ID текущей порции.
			$query = http_build_query(['filter' => ['id' => $chunk], 'limit' => count($chunk)], '', '&', PHP_QUERY_RFC3986);
			$response = $this->client->request('GET', '/api/v4/tasks?' . $query);

			// Собираем только запрошенные задачи в порядке, в котором их вернула amoCRM.
			foreach ($response['_embedded']['tasks'] ?? [] as $task) {
				if (isset($pendingIds[$task['id']])) {
					$result[] = $task;
					unset($pendingIds[$task['id']]);
				}
			}
		}

		return $result;
	}

	/**
	 * Получает одну страницу задач через GET /api/v4/tasks, до 250 задач на странице.
	 *
	 * Пример получения незавершённых задач по сделке 10
	 *
	 * 	$page = $tasks->findByFilter([
	 * 		'filter' => [
	 * 			'entity_type' => 'leads',
	 * 			'entity_id' => 10,
	 * 			'is_completed' => 0,
	 * 		],
	 * 		'limit' => 25,
	 * 	]);
	 *
	 * filter принимает id, task_type, responsible_user_id, is_completed (0 или 1), entity_type, entity_id и
	 * updated_at. Для entity_id также укажите entity_type.
	 *
	 * Пример поиска задач по диапазону дат изменения
	 *
	 * 	$page = $tasks->findByFilter([
	 * 		'filter' => [
	 * 			'updated_at' => [
	 * 				'from' => 1796803200,
	 * 				'to' => 1796889599,
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 40,
	 * 			'text' => 'Перезвонить',
	 * 			'complete_till' => 1796803200,
	 * 			'is_completed' => false,
	 * 		],
	 * 	]
	 *
	 * @param array $params Параметры запроса. page задаёт номер страницы, limit — её размер, filter — условия отбора.
	 *                      Для фильтра по entity_id укажите также entity_type. Сортировка order поддерживает
	 *                      поля created_at, complete_till и id со значениями asc или desc.
	 * @return array[] Список задач на запрошенной странице. Если в ответе amoCRM нет списка, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findByFilter(array $params = []): array
	{
		// Собираем путь со строкой запроса из переданных параметров.
		$path = '/api/v4/tasks';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['tasks'] ?? [];
	}

	/**
	 * Обновляет задачи через PATCH /api/v4/tasks, до 250 за запрос.
	 * При ошибке уже отправленные порции могут быть записаны.
	 *
	 * Пример завершения задачи 40 с записью результата
	 *
	 * 	$updated = $tasks->update([
	 * 		[
	 * 			'id' => 40,
	 * 			'is_completed' => true,
	 * 			'result' => [
	 * 				'text' => 'Связались с клиентом',
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * text — описание, complete_till — срок в секундах Unix, task_type_id — ID типа задачи,
	 * responsible_user_id — ID ответственного. Для привязки передайте entity_id и entity_type, например leads.
	 * Каждой записи нужен id. Для редактирования задачи укажите её text. Для завершения достаточно id
	 * и is_completed со значением true. Текст итога можно передать в result['text'].
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 40,
	 * 			'updated_at' => 1796803200,
	 * 			'request_id' => '0',
	 * 		],
	 * 	]
	 *
	 * @param array $data Список задач с id и изменяемыми полями. Для завершения передайте is_completed со значением true
	 *                    и результат выполнения в result['text'].
	 * @return array[] Список результатов обновления с ID задачи (id) и временем изменения (updated_at, Unix-время).
	 *                 Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(array $data): array
	{
		// Отправляем порции и собираем результаты обновления из ответов API.
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('PATCH', '/api/v4/tasks', $batch);

			foreach ($response['_embedded']['tasks'] ?? [] as $record) {
				$result[] = $record;
			}
		}

		return $result;
	}
}
