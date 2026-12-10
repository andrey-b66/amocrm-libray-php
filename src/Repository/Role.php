<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/**
 * Операции с ролями требуют прав администратора аккаунта.
 *
 * @see https://www.amocrm.ru/developers/content/crm_platform/users-api
 */
class Role
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий ролей.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $roles = new \Amocrm\Repository\Role($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Получает одну страницу ролей через GET /api/v4/roles.
	 *
	 * Пример получения ролей вместе с ID пользователей, которым они назначены
	 *
	 * 	$page = $roles->getList([
	 * 		'page' => 1,
	 * 		'limit' => 25,
	 * 		'with' => 'users',
	 * 	]);
	 *
	 * page и limit управляют выдачей. with => 'users' запрашивает ID пользователей с этой ролью.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 30,
	 * 			'name' => 'Менеджер',
	 * 			'rights' => [
	 * 				'mail_access' => true,
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param array $params Параметры page, limit (до 250) и with. Значение users в with добавляет ID пользователей роли.
	 * @return array[] Список ролей с id, name и rights. Если в ответе нет списка, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function getList(array $params = []): array
	{
		// Собираем путь со строкой запроса из переданных параметров.
		$path = '/api/v4/roles';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['roles'] ?? [];
	}

	/**
	 * Получает одну роль через GET /api/v4/roles/{id}.
	 *
	 * Пример получения роли 30 вместе с ID её пользователей
	 *
	 *     $role = $roles->findById(30, 'users');
	 *
	 * В $with передайте 'users', если нужны ID пользователей, связанных с ролью.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 30,
	 * 		'name' => 'Менеджер',
	 * 		'rights' => [
	 * 			'mail_access' => true,
	 * 		],
	 * 	]
	 *
	 * @param int $id ID роли в аккаунте amoCRM.
	 * @param string $with Значение users запрашивает ID пользователей, которым назначена роль.
	 * @return array Данные роли, например id, name и rights. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(int $id, string $with = ''): array
	{
		// Добавляем with к пути роли, если запрошены связанные пользователи.
		$path = '/api/v4/roles/' . $id;

		if ($with !== '') {
			$path .= '?with=' . rawurlencode($with);
		}

		return $this->client->request('GET', $path);
	}

	/**
	 * Создаёт роли через POST /api/v4/roles, до 250 за запрос.
	 * При ошибке предыдущие порции могут быть записаны.
	 *
	 * Пример создания роли с правами на сделки, задачи, контакты и компании
	 *
	 * 	$created = $roles->create([
	 * 		[
	 * 			'name' => 'Менеджер',
	 * 			'rights' => [
	 * 				'leads' => [
	 * 					'add' => 'A',
	 * 					'edit' => 'G',
	 * 					'view' => 'G',
	 * 					'delete' => 'D',
	 * 					'export' => 'D',
	 * 				],
	 * 				'tasks' => [
	 * 					'edit' => 'A',
	 * 					'delete' => 'D',
	 * 				],
	 * 				'contacts' => [
	 * 					'add' => 'A',
	 * 					'edit' => 'G',
	 * 					'view' => 'G',
	 * 					'delete' => 'D',
	 * 					'export' => 'D',
	 * 				],
	 * 				'companies' => [
	 * 					'add' => 'A',
	 * 					'edit' => 'G',
	 * 					'view' => 'G',
	 * 					'delete' => 'D',
	 * 					'export' => 'D',
	 * 				],
	 * 				'mail_access' => true,
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * Права задаются по типам сущностей, например rights['leads']['edit'] = 'G'. Коды A, G, M и D обозначают
	 * полный доступ, доступ в пределах группы, доступ к своим записям и запрет. Можно передать request_id.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 30,
	 * 			'name' => 'Менеджер',
	 * 			'rights' => [
	 * 				'mail_access' => true,
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param array $data Список ролей с name. Права передаются в rights в формате API.
	 * @return array[] Список созданных ролей с id, name и rights. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		// Отправляем порции и собираем созданные роли из ответов API.
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('POST', '/api/v4/roles', $batch);

			foreach ($response['_embedded']['roles'] ?? [] as $role) {
				$result[] = $role;
			}
		}

		return $result;
	}

	/**
	 * Обновляет одну роль через PATCH /api/v4/roles/{id}.
	 *
	 * Пример переименования роли 30
	 *
	 * 	$updated = $roles->update(30, [
	 * 		'name' => 'Старший менеджер',
	 * 	]);
	 *
	 * Можно менять название и настройки rights, включая доступ к почте, спискам и этапам. Для прав на этап
	 * передайте entity_type, pipeline_id, status_id и rights в одном элементе status_rights.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 30,
	 * 		'name' => 'Старший менеджер',
	 * 		'rights' => [
	 * 			'mail_access' => true,
	 * 		],
	 * 	]
	 *
	 * @param int $id ID роли.
	 * @param array $data Поля одной роли, например name или rights. Для сброса прав на статусы передайте
	 *                    null или [] в rights['status_rights'].
	 * @return array Данные обновлённой роли. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function update(int $id, array $data): array
	{
		return $this->client->request('PATCH', '/api/v4/roles/' . $id, $data);
	}

	/**
	 * Удаляет одну роль через DELETE /api/v4/roles/{id}.
	 *
	 * Пример удаления роли 30
	 *
	 *     $roles->delete(30);
	 *
	 * $id — ID роли, который возвращают getList() и findById().
	 *
	 * Результат вызова
	 *
	 * HTTP 204 без тела. Метод возвращает void.
	 *
	 * @param int $id ID удаляемой роли.
	 * @return void При успешном удалении amoCRM отвечает HTTP 204 без тела.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function delete(int $id): void
	{
		$this->client->request('DELETE', '/api/v4/roles/' . $id);
	}
}
