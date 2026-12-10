<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/**
 * Работает с воронками сделок. В аккаунте может быть до 50 воронок.
 * Для создания, изменения и удаления нужны права администратора.
 *
 * @see https://www.amocrm.ru/developers/content/crm_platform/leads_pipelines
 */
class Pipeline
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM и создаёт репозиторий воронок сделок.
	 *
	 *     $pipelines = new \Amocrm\Repository\Pipeline($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Получает список воронок сделок в аккаунте.
	 *
	 *     $list = $pipelines->getList();
	 *
	 * Вызов без аргументов.
	 *
	 * Метод вызывается без аргументов. Из ответа берётся _embedded['pipelines']. Внутри каждой воронки
	 * остаются её этапы в _embedded['statuses'].
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 13513,
	 * 			'name' => 'Розница',
	 * 			'sort' => 10,
	 * 			'is_main' => false,
	 * 			'is_unsorted_on' => true,
	 * 			'_embedded' => [
	 * 				'statuses' => [
	 * 					[
	 * 						'id' => 30846280,
	 * 						'name' => 'Новая заявка',
	 * 						'sort' => 20,
	 * 					],
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @return array[] Список воронок с id, name и этапами в _embedded['statuses']. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function getList(): array
	{
		// Извлекаем список воронок из ответа amoCRM.
		$response = $this->client->request('GET', '/api/v4/leads/pipelines');

		return $response['_embedded']['pipelines'] ?? [];
	}

	/**
	 * Получает одну воронку сделок по её ID.
	 *
	 *     $pipeline = $pipelines->findById(13513);
	 *
	 * $id — ID воронки. ID её этапов можно взять из _embedded['statuses'] в ответе.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 13513,
	 * 		'name' => 'Розница',
	 * 		'sort' => 10,
	 * 		'is_main' => false,
	 * 		'is_unsorted_on' => true,
	 * 		'_embedded' => [
	 * 			'statuses' => [
	 * 				[
	 * 					'id' => 30846280,
	 * 					'name' => 'Новая заявка',
	 * 					'sort' => 20,
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param int $id ID воронки сделок.
	 * @return array Данные воронки с id, name и этапами в _embedded['statuses']. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(int $id): array
	{
		return $this->client->request('GET', '/api/v4/leads/pipelines/' . $id);
	}

	/**
	 * Создаёт одну или несколько воронок сделок одним запросом.
	 *
	 * 	$created = $pipelines->create([
	 * 		[
	 * 			'name' => 'Розница',
	 * 			'sort' => 10,
	 * 			'is_main' => false,
	 * 			'is_unsorted_on' => true,
	 * 			'_embedded' => [
	 * 				'statuses' => [
	 * 					[
	 * 						'name' => 'Новая заявка',
	 * 						'sort' => 20,
	 * 					],
	 * 				],
	 * 			],
	 * 		],
	 * 		[
	 * 			'name' => 'Опт',
	 * 			'sort' => 20,
	 * 			'is_main' => false,
	 * 			'is_unsorted_on' => true,
	 * 			'_embedded' => [
	 * 				'statuses' => [
	 * 					[
	 * 						'name' => 'Запрос цены',
	 * 						'sort' => 20,
	 * 					],
	 * 				],
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * Для нового этапа в _embedded['statuses'] передайте name и sort.
	 *
	 * Пример записи для переименования системного этапа при создании воронки
	 *
	 * 	[
	 * 		'id' => 142,
	 * 		'name' => 'Оплачено',
	 * 	]
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 13513,
	 * 			'name' => 'Розница',
	 * 			'_embedded' => [
	 * 				'statuses' => [
	 * 					[
	 * 						'id' => 30846280,
	 * 						'name' => 'Новая заявка',
	 * 					],
	 * 				],
	 * 			],
	 * 		],
	 * 		[
	 * 			'id' => 13514,
	 * 			'name' => 'Опт',
	 * 			'_embedded' => [
	 * 				'statuses' => [
	 * 					[
	 * 						'id' => 30846281,
	 * 						'name' => 'Запрос цены',
	 * 					],
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param array $data Список воронок. Для каждой обязательны name, sort, is_main и is_unsorted_on.
	 *                    В _embedded['statuses'] можно передать этапы, в том числе новые названия системных этапов 142 и 143.
	 *                    Если передать request_id, amoCRM вернёт его в ответе.
	 * @return array[] Список созданных воронок с id и настройками. При ответе без списка возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		// Отправляем список воронок и извлекаем созданные воронки из ответа.
		$response = $this->client->request('POST', '/api/v4/leads/pipelines', $data);

		return $response['_embedded']['pipelines'] ?? [];
	}

	/**
	 * Обновляет одну воронку сделок по её ID.
	 *
	 * 	$updated = $pipelines->update(13513, [
	 * 		'name' => 'Розничные продажи',
	 * 	]);
	 *
	 * $data — поля одной воронки. is_main и is_unsorted_on принимают bool, sort — целое число.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 13513,
	 * 		'name' => 'Розничные продажи',
	 * 		'sort' => 10,
	 * 		'is_main' => false,
	 * 		'is_unsorted_on' => true,
	 * 		'_embedded' => [
	 * 			'statuses' => [
	 * 				[
	 * 					'id' => 30846280,
	 * 					'name' => 'Новая заявка',
	 * 					'sort' => 20,
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param int $id ID воронки сделок.
	 * @param array $data Передайте хотя бы одно поле из name, sort, is_main и is_unsorted_on.
	 * @return array Данные обновлённой воронки. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(int $id, array $data): array
	{
		return $this->client->request('PATCH', '/api/v4/leads/pipelines/' . $id, $data);
	}

	/**
	 * Удаляет одну воронку сделок. amoCRM отклонит удаление последней воронки или воронки со сделками.
	 *
	 *     $pipelines->delete(13513);
	 *
	 * $id — ID пустой воронки. Даже пустую воронку нельзя удалить, если она последняя.
	 *
	 * Результат вызова
	 *
	 * HTTP 204 без тела. Метод возвращает void.
	 *
	 * @param int $id ID удаляемой воронки.
	 * @return void При успешном удалении amoCRM возвращает HTTP 204 без тела ответа.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function delete(int $id): void
	{
		$this->client->request('DELETE', '/api/v4/leads/pipelines/' . $id);
	}
}
