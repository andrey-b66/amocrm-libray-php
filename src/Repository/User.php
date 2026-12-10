<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/**
 * Операции с пользователями требуют прав администратора аккаунта.
 *
 * @see https://www.amocrm.ru/developers/content/crm_platform/users-api
 */
class User
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий пользователей.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $users = new \Amocrm\Repository\User($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Получает одну страницу пользователей через GET /api/v4/users.
	 *
	 * Пример получения первой страницы пользователей вместе с ролями и группами
	 *
	 * 	$page = $users->getList([
	 * 		'page' => 1,
	 * 		'limit' => 25,
	 * 		'with' => 'role,group',
	 * 	]);
	 *
	 * page и limit управляют выдачей. В with можно передать несколько значений через запятую, например
	 * 'role,group'. Другие значения перечислены у findById().
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 12,
	 * 			'name' => 'Иван Иванов',
	 * 			'email' => 'ivan@example.com',
	 * 			'rights' => [
	 * 				'is_active' => true,
	 * 				'role_id' => 30,
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param array $params Параметры API page, limit (до 250) и with.
	 * @return array[] Список пользователей с id, name, email и rights. Если в ответе нет списка, возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function getList(array $params = []): array
	{
		// Собираем путь со строкой запроса из переданных параметров.
		$path = '/api/v4/users';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		$response = $this->client->request('GET', $path);

		return $response['_embedded']['users'] ?? [];
	}

	/**
	 * Получает пользователя через GET /api/v4/users/{id}.
	 *
	 * Пример получения пользователя 20 вместе с его ролью и группой
	 *
	 *     $user = $users->findById(20, 'role,group');
	 *
	 * rights содержит настройки доступа, группу и роль. При with = 'role,group' описания запрошенных сущностей
	 * передаются дополнительно в _embedded, если они назначены.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'id' => 12,
	 * 		'name' => 'Иван Иванов',
	 * 		'email' => 'ivan@example.com',
	 * 		'rights' => [
	 * 			'is_active' => true,
	 * 			'role_id' => 30,
	 * 		],
	 * 	]
	 *
	 * @param int $id ID пользователя в аккаунте amoCRM.
	 * @param string $with Дополнительные данные через запятую. Доступны role, group, uuid, amojo_id, user_rank и phone_number.
	 * @return array Данные одного пользователя. Поле rights['is_active'] показывает его активность. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findById(int $id, string $with = ''): array
	{
		// Добавляем with к пути пользователя, если запрошены дополнительные данные.
		$path = '/api/v4/users/' . $id;

		if ($with !== '') {
			$path .= '?with=' . rawurlencode($with);
		}

		return $this->client->request('GET', $path);
	}

	/**
	 * Добавляет пользователей через POST /api/v4/users, до 10 за запрос.
	 * amoCRM ограничивает добавление в аккаунты с более чем 100 пользователями, кроме тарифа Enterprise.
	 * При ошибке предыдущие порции могут быть записаны.
	 *
	 * Пример добавления нового пользователя с существующей ролью 30
	 *
	 * 	$created = $users->create([
	 * 		[
	 * 			'name' => 'Иван Иванов',
	 * 			'email' => 'ivan@example.com',
	 * 			'password' => $initialPassword,
	 * 			'rights' => [
	 * 				'role_id' => 30,
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * Укажите email. Для нового пользователя name ограничено 50 символами, а password должен содержать минимум
	 * 6 символов, цифру и буквы обоих регистров. Дополнительно можно передать lang (ru, en, es). Передайте
	 * rights['role_id'] или задайте права вручную, например rights['leads'] с ключами add, edit, view, delete
	 * и export.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 12,
	 * 			'name' => 'Иван Иванов',
	 * 			'email' => 'ivan@example.com',
	 * 			'rights' => [
	 * 				'is_active' => true,
	 * 				'role_id' => 30,
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param array $data Список пользователей с email. Для нового пользователя нужны также name и password.
	 *                    Права можно задать в rights или назначить готовую роль через rights['role_id'].
	 * @return array[] Список добавленных пользователей. Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function create(array $data): array
	{
		// Отправляем порции и собираем добавленных пользователей из ответов API.
		$result = [];

		foreach (array_chunk($data, 10) as $batch) {
			$response = $this->client->request('POST', '/api/v4/users', $batch);

			foreach ($response['_embedded']['users'] ?? [] as $user) {
				$result[] = $user;
			}
		}

		return $result;
	}

	/**
	 * Активирует пользователей через POST /api/v4/users/activate, до 10 за запрос.
	 * Операция доступна на тарифе Enterprise для пользователей без прав администратора.
	 *
	 * Пример активации пользователей 20 и 21
	 *
	 * 	$users->activate([
	 * 		[
	 * 			'id' => 20,
	 * 		],
	 * 		[
	 * 			'id' => 21,
	 * 		],
	 * 	]);
	 *
	 * Передайте список записей с id, даже если пользователь один. Операция требует прав администратора.
	 *
	 * Результат вызова
	 *
	 * HTTP 202 без тела. Метод возвращает void. Для проверки результата используйте findById() и rights['is_active'].
	 *
	 * @param array $data Список записей с id пользователя в аккаунте.
	 * @return void При принятии запроса amoCRM отвечает HTTP 202 без тела. Пустой список пропускается.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function activate(array $data): void
	{
		// Отправляем на активацию не более десяти пользователей в каждой порции.
		foreach (array_chunk($data, 10) as $batch) {
			$this->client->request('POST', '/api/v4/users/activate', $batch);
		}
	}

	/**
	 * Деактивирует пользователей через POST /api/v4/users/deactivate, до 10 за запрос.
	 * Операция доступна на тарифе Enterprise для пользователей без прав администратора.
	 *
	 * Пример деактивации пользователя 20
	 *
	 * 	$users->deactivate([
	 * 		[
	 * 			'id' => 20,
	 * 		],
	 * 	]);
	 *
	 * Передайте список записей с id. Метод требует прав администратора. Пользователей с правами администратора
	 * деактивировать этим способом нельзя.
	 *
	 * Результат вызова
	 *
	 * HTTP 204 без тела. Метод возвращает void.
	 *
	 * @param array $data Список записей с id пользователя в аккаунте.
	 * @return void При успешной деактивации amoCRM отвечает HTTP 204 без тела. Пустой список пропускается.
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function deactivate(array $data): void
	{
		// Отправляем на деактивацию не более десяти пользователей в каждой порции.
		foreach (array_chunk($data, 10) as $batch) {
			$this->client->request('POST', '/api/v4/users/deactivate', $batch);
		}
	}
}
