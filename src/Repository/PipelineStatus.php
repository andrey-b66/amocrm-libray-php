<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/**
 * Работает с этапами одной воронки сделок. В воронке может быть до 100 этапов, включая системные.
 * Для создания, изменения и удаления нужны права администратора.
 *
 * @see https://www.amocrm.ru/developers/content/crm_platform/leads_pipelines
 */
class PipelineStatus
{
	private Client $client;
	private string $path;

	/**
	 * Принимает клиент amoCRM и ID воронки. Создаёт репозиторий её этапов.
	 *
	 *     $statuses = new \Amocrm\Repository\PipelineStatus($client, 13513);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 * @param int $pipelineId ID воронки сделок.
	 */
	public function __construct(Client $client, int $pipelineId)
	{
		// Сохраняем клиент и путь к этапам выбранной воронки.
		$this->client = $client;
		$this->path = '/api/v4/leads/pipelines/' . $pipelineId . '/statuses';
	}

	/**
	 * Получает список этапов выбранной воронки.
	 *
	 *     $list = $statuses->getList('descriptions');
	 *
	 * По умолчанию описания не запрашиваются. Передайте строку 'descriptions', чтобы получить массив
	 * descriptions у этапов.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 17079863,
	 * 			'name' => 'Заявка принята',
	 * 			'pipeline_id' => 13513,
	 * 			'sort' => 10,
	 * 			'descriptions' => [
	 * 				[
	 * 					'id' => 123,
	 * 					'level' => 'newbie',
	 * 					'description' => 'Проверьте контакты клиента.',
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param string $with Передайте descriptions, чтобы получить описания этапов.
	 * @return array[] Список этапов с id, name и sort. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function getList(string $with = ''): array
	{
		// Добавляем with, если вызывающий код запросил дополнительные данные.
		$path = $this->path;

		if ($with !== '') {
			$path .= '?with=' . rawurlencode($with);
		}

		// Извлекаем список этапов из ответа amoCRM.
		$response = $this->client->request('GET', $path);

		return $response['_embedded']['statuses'] ?? [];
	}

	/**
	 * Получает один этап выбранной воронки по его ID.
	 *
	 *     $status = $statuses->findById(17079863, 'descriptions');
	 *
	 * $id — ID этапа, а ID воронки задан в pipelineStatuses(13513). $with = 'descriptions' добавит описания
	 * для настроенных уровней.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 17079863,
	 * 		'name' => 'Заявка принята',
	 * 		'pipeline_id' => 13513,
	 * 		'sort' => 10,
	 * 		'descriptions' => [
	 * 			[
	 * 				'id' => 123,
	 * 				'level' => 'newbie',
	 * 				'description' => 'Проверьте контакты клиента.',
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param int $id ID этапа в выбранной воронке.
	 * @param string $with Передайте descriptions, чтобы получить описания этапа.
	 * @return array Данные этапа с id, name и sort. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(int $id, string $with = ''): array
	{
		// Добавляем with к пути этапа, если вызывающий код запросил дополнительные данные.
		$path = $this->path . '/' . $id;

		if ($with !== '') {
			$path .= '?with=' . rawurlencode($with);
		}

		return $this->client->request('GET', $path);
	}

	/**
	 * Создаёт один или несколько этапов в выбранной воронке одним запросом.
	 *
	 * 	$created = $statuses->create([
	 * 		[
	 * 			'name' => 'Заявка принята',
	 * 			'sort' => 10,
	 * 			'descriptions' => [
	 * 				[
	 * 					'level' => 'newbie',
	 * 					'description' => 'Проверьте контакты клиента.',
	 * 				],
	 * 			],
	 * 		],
	 * 		[
	 * 			'name' => 'Счёт отправлен',
	 * 			'sort' => 20,
	 * 			'color' => '#c1e0ff',
	 * 		],
	 * 	]);
	 *
	 * У каждого этапа обязательны name и sort. Для color используйте строку вида '#c1e0ff' из палитры. В
	 * descriptions можно задать до трёх описаний по одному на каждый уровень.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 17079863,
	 * 			'name' => 'Заявка принята',
	 * 			'sort' => 10,
	 * 		],
	 * 		[
	 * 			'id' => 17079864,
	 * 			'name' => 'Счёт отправлен',
	 * 			'sort' => 20,
	 * 		],
	 * 	]
	 *
	 * @param array $data Список этапов. Для каждого обязательны name и sort. Можно добавить color, request_id и descriptions.
	 *                    Для описания передайте level (newbie, candidate или master) и description (до 1000 символов).
	 *                    На каждый уровень можно передать по одному описанию.
	 * @return array[] Список созданных этапов с id и настройками. При ответе без списка возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		// Отправляем список этапов и извлекаем созданные этапы из ответа.
		$response = $this->client->request('POST', $this->path, $data);

		return $response['_embedded']['statuses'] ?? [];
	}

	/**
	 * Обновляет один этап выбранной воронки по его ID.
	 *
	 * 	$updated = $statuses->update(17079863, [
	 * 		'name' => 'Счёт отправлен',
	 * 	]);
	 * 	$updated = $statuses->update(17079863, [
	 * 		'descriptions' => [
	 * 			[
	 * 				'id' => 123,
	 * 				'level' => 'newbie',
	 * 				'description' => 'Проверьте реквизиты перед отправкой.',
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * Пример удаления описания. Передаём его ID и уровень пользователя.
	 *
	 * 	$updated = $statuses->update(17079863, [
	 * 		'descriptions' => [
	 * 			[
	 * 				'id' => 123,
	 * 				'level' => 'newbie',
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 17079863,
	 * 		'name' => 'Заявка принята',
	 * 		'pipeline_id' => 13513,
	 * 		'sort' => 10,
	 * 		'descriptions' => [
	 * 			[
	 * 				'id' => 123,
	 * 				'level' => 'newbie',
	 * 				'description' => 'Проверьте реквизиты перед отправкой.',
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param int $id ID этапа в выбранной воронке.
	 * @param array $data Передайте хотя бы одно поле из name, sort, color и descriptions.
	 *                    Для нового описания передайте level и description, для изменения добавьте id описания.
	 *                    Для удаления передайте только id описания и level.
	 * @return array Данные обновлённого этапа. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(int $id, array $data): array
	{
		return $this->client->request('PATCH', $this->path . '/' . $id, $data);
	}

	/**
	 * Удаляет один этап выбранной воронки. amoCRM переносит сделки с удалённого этапа на первый этап той же воронки.
	 *
	 *     $statuses->delete(17079863);
	 *
	 * $id относится к этапу в выбранной воронке. Перед удалением можно проверить is_editable через findById().
	 *
	 * Результат вызова
	 *
	 * HTTP 204 без тела. Метод возвращает void.
	 *
	 * @param int $id ID удаляемого этапа.
	 * @return void При успешном удалении amoCRM возвращает HTTP 204 без тела ответа.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function delete(int $id): void
	{
		$this->client->request('DELETE', $this->path . '/' . $id);
	}
}
