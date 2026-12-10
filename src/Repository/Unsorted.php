<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/**
 * Работает с заявками в системном этапе «Неразобранное».
 * Список может содержать звонки, формы, чаты и письма. Через API можно создавать заявки из звонков и форм.
 *
 * @see https://www.amocrm.ru/developers/content/crm_platform/unsorted-api
 */
class Unsorted
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM и создаёт репозиторий неразобранных заявок.
	 *
	 *     $unsorted = new \Amocrm\Repository\Unsorted($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Получает страницу неразобранных заявок.
	 *
	 * 	$list = $unsorted->findByFilter([
	 * 		'page' => 1,
	 * 		'limit' => 50,
	 * 		'filter' => [
	 * 			'pipeline_id' => 13513,
	 * 			'category' => [
	 * 				'sip',
	 * 				'forms',
	 * 			],
	 * 		],
	 * 		'order' => [
	 * 			'created_at' => 'desc',
	 * 		],
	 * 	]);
	 *
	 * filter['uid'] принимает UID строкой или массивом строк. Для сортировки используйте, например,
	 * ['updated_at' => 'asc'] в order.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'uid' => 'a1b2c3',
	 * 			'category' => 'sip',
	 * 			'pipeline_id' => 13513,
	 * 			'metadata' => [
	 * 				'phone' => '+79990000000',
	 * 				'duration' => 54,
	 * 			],
	 * 			'_embedded' => [
	 * 				'leads' => [
	 * 					[
	 * 						'id' => 10,
	 * 					],
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param array $params Параметры page, limit (до 250), filter и order. В filter можно передать uid строкой или списком,
	 *                      category списком (sip, mail, forms, chats) и pipeline_id. Сортировка по created_at или updated_at.
	 * @return array[] Список заявок с uid, категорией, метаданными и связанными сущностями. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findByFilter(array $params = []): array
	{
		// Добавляем переданные фильтры и параметры страницы к пути запроса.
		$path = '/api/v4/leads/unsorted';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		// Извлекаем список заявок из ответа amoCRM.
		$response = $this->client->request('GET', $path);

		return $response['_embedded']['unsorted'] ?? [];
	}

	/**
	 * Получает одну неразобранную заявку по её UID.
	 *
	 *     $application = $unsorted->findByUid($uid);
	 *
	 * Передайте UID из поля uid, например 'a1b2c3'. У заявки отдельно есть source_uid, который задаёт
	 * интеграция, и ID сделки в _embedded['leads'].
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'uid' => 'a1b2c3',
	 * 		'category' => 'sip',
	 * 		'pipeline_id' => 13513,
	 * 		'metadata' => [
	 * 			'phone' => '+79990000000',
	 * 			'duration' => 54,
	 * 		],
	 * 		'_embedded' => [
	 * 			'leads' => [
	 * 				[
	 * 					'id' => 10,
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param string $uid UID заявки из поля uid в ответе amoCRM.
	 * @return array Данные заявки, включая категорию, метаданные и связанные сущности. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function findByUid(string $uid): array
	{
		return $this->client->request('GET', '/api/v4/leads/unsorted/' . rawurlencode($uid));
	}

	/**
	 * Создаёт одну или несколько неразобранных заявок из звонков одним запросом.
	 *
	 * 	$created = $unsorted->createSip([
	 * 		[
	 * 			'source_name' => 'Телефония',
	 * 			'source_uid' => 'call-123',
	 * 			'_embedded' => [
	 * 				'leads' => [
	 * 					[
	 * 						'name' => 'Входящий звонок',
	 * 					],
	 * 				],
	 * 				'contacts' => [
	 * 					[
	 * 						'name' => 'Иван',
	 * 					],
	 * 				],
	 * 				'companies' => [
	 * 					[
	 * 						'name' => 'Пример',
	 * 					],
	 * 				],
	 * 			],
	 * 			'metadata' => [
	 * 				'phone' => '+79990000000',
	 * 				'called_at' => 1796803200,
	 * 				'duration' => 54,
	 * 				'uniq' => 'call-123',
	 * 				'service_code' => 'my-telephony',
	 * 				'link' => 'https://example.com/records/123.mp3',
	 * 				'is_call_event_needed' => true,
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * Для каждой заявки передайте отдельный source_uid и metadata звонка. Строковый request_id можно указать
	 * для сопоставления результатов.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'uid' => 'a1b2c3',
	 * 			'account_id' => 15,
	 * 			'request_id' => '0',
	 * 			'_embedded' => [
	 * 				'leads' => [
	 * 					[
	 * 						'id' => 10,
	 * 					],
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param array $data Список заявок с source_name, source_uid, metadata звонка и моделями сущностей в _embedded.
	 *                    Можно передать pipeline_id, created_at (Unix Timestamp) и request_id.
	 * @return array[] Созданные заявки с uid, request_id и ID связанных сущностей в _embedded.
	 *                 При ответе без списка возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function createSip(array $data): array
	{
		// Отправляем список заявок из звонков и извлекаем созданные записи из ответа.
		$response = $this->client->request('POST', '/api/v4/leads/unsorted/sip', $data);

		return $response['_embedded']['unsorted'] ?? [];
	}

	/**
	 * Создаёт одну или несколько неразобранных заявок из веб-форм одним запросом.
	 *
	 * 	$created = $unsorted->createForms([
	 * 		[
	 * 			'source_name' => 'Сайт',
	 * 			'source_uid' => 'form-submit-456',
	 * 			'_embedded' => [
	 * 				'leads' => [
	 * 					[
	 * 						'name' => 'Заявка с сайта',
	 * 					],
	 * 				],
	 * 			],
	 * 			'metadata' => [
	 * 				'form_id' => 'callback',
	 * 				'form_name' => 'Заказать звонок',
	 * 				'form_page' => 'https://example.com/callback',
	 * 				'form_sent_at' => 1796803200,
	 * 				'ip' => '192.0.2.10',
	 * 				'referer' => 'https://example.com/',
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * Для каждой заявки передайте отдельный source_uid и metadata формы. Строковый request_id можно указать
	 * для сопоставления результатов.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'uid' => 'a1b2c3',
	 * 			'account_id' => 15,
	 * 			'request_id' => '0',
	 * 			'_embedded' => [
	 * 				'leads' => [
	 * 					[
	 * 						'id' => 10,
	 * 					],
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param array $data Список заявок. Для каждой обязательны source_name, source_uid и metadata формы.
	 *                    В _embedded можно передать сделку, контакт и компанию. Также доступны pipeline_id, created_at и request_id.
	 * @return array[] Созданные заявки с uid, request_id и ID связанных сущностей в _embedded.
	 *                 При ответе без списка возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function createForms(array $data): array
	{
		// Отправляем список заявок из форм и извлекаем созданные записи из ответа.
		$response = $this->client->request('POST', '/api/v4/leads/unsorted/forms', $data);

		return $response['_embedded']['unsorted'] ?? [];
	}

	/**
	 * Принимает одну неразобранную заявку и переводит сделку из «Неразобранного» в этап воронки.
	 *
	 * 	$accepted = $unsorted->accept($uid, [
	 * 		'user_id' => 123123,
	 * 		'status_id' => 30846280,
	 * 	]);
	 *
	 * Вызов accept($uid) отправляет запрос без тела. Передайте $data, если хотите указать пользователя или
	 * этап.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'uid' => 'a1b2c3',
	 * 		'category' => 'sip',
	 * 		'pipeline_id' => 13513,
	 * 		'_embedded' => [
	 * 			'leads' => [
	 * 				[
	 * 					'id' => 10,
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param string $uid UID принимаемой заявки.
	 * @param array|null $data Можно передать user_id для действия от имени пользователя и status_id для выбора этапа сделки.
	 * @return array Данные принятой заявки и ID связанных сущностей в _embedded. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function accept(string $uid, ?array $data = null): array
	{
		return $this->client->request('POST', '/api/v4/leads/unsorted/' . rawurlencode($uid) . '/accept', $data);
	}

	/**
	 * Отклоняет одну неразобранную заявку. amoCRM переносит её сущности в корзину.
	 *
	 * 	$declined = $unsorted->decline($uid, [
	 * 		'user_id' => 123123,
	 * 	]);
	 *
	 * Вызов decline($uid) отправляет запрос без тела. При наличии $data библиотека отправляет JSON в теле
	 * DELETE.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'uid' => 'a1b2c3',
	 * 		'category' => 'sip',
	 * 		'pipeline_id' => 13513,
	 * 		'_embedded' => [
	 * 			'leads' => [
	 * 				[
	 * 					'id' => 10,
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param string $uid UID отклоняемой заявки.
	 * @param array|null $data Можно передать user_id для отклонения от имени указанного пользователя.
	 * @return array Данные отклонённой заявки и ID сущностей, перенесённых в корзину. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function decline(string $uid, ?array $data = null): array
	{
		return $this->client->request('DELETE', '/api/v4/leads/unsorted/' . rawurlencode($uid) . '/decline', $data);
	}

	/**
	 * Привязывает неразобранный чат к существующей сделке или покупателю.
	 *
	 * 	$linked = $unsorted->link($chatUid, [
	 * 		'link' => [
	 * 			'entity_type' => 'leads',
	 * 			'entity_id' => 93144801,
	 * 		],
	 * 	]);
	 *
	 * $data должен содержать ассоциативный массив link. Для покупателя укажите entity_type => 'customers', и
	 * тогда ответ содержит _embedded['customers'].
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'uid' => 'a1b2c3',
	 * 		'_embedded' => [
	 * 			'leads' => [
	 * 				[
	 * 					'id' => 93144801,
	 * 				],
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param string $uid UID неразобранной заявки категории chats.
	 * @param array $data В link укажите entity_id и entity_type (leads или customers). Можно передать user_id
	 *                    и указать ID контакта для привязки в link['metadata']['contact_id'].
	 * @return array UID заявки и данные сущности, к которой привязан чат, в _embedded. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function link(string $uid, array $data): array
	{
		return $this->client->request('POST', '/api/v4/leads/unsorted/' . rawurlencode($uid) . '/link', $data);
	}

	/**
	 * Получает сводку по неразобранным заявкам.
	 *
	 * 	$summary = $unsorted->summary([
	 * 		'filter' => [
	 * 			'pipeline_id' => 13513,
	 * 			'created_at' => [
	 * 				'from' => 1796774400,
	 * 				'to' => 1796860799,
	 * 			],
	 * 		],
	 * 	]);
	 *
	 * Вызов summary() даёт сводку без фильтров. created_at ограничивает период создания и принятия заявок.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		'total' => 12,
	 * 		'accepted' => 5,
	 * 		'declined' => 2,
	 * 		'average_sort_time' => 60,
	 * 		'categories' => [
	 * 			'sip' => [
	 * 				'total' => 7,
	 * 			],
	 * 			'forms' => [
	 * 				'total' => 5,
	 * 			],
	 * 		],
	 * 	]
	 *
	 * @param array $params В filter можно передать uid строкой или списком, pipeline_id и created_at.
	 *                      В created_at передаётся Unix Timestamp для начала периода или диапазон с ключами from и to.
	 * @return array Общее число заявок, число принятых и отклонённых, среднее время разбора в секундах
	 *               и количество по категориям. При HTTP 204 возвращается [].
	 * @throws AmocrmException При ошибке запроса к amoCRM.
	 */
	public function summary(array $params = []): array
	{
		// Добавляем переданные фильтры к пути запроса сводки.
		$path = '/api/v4/leads/unsorted/summary';
		$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

		if ($query !== '') {
			$path .= '?' . $query;
		}

		return $this->client->request('GET', $path);
	}
}
