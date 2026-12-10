<?php

declare(strict_types=1);

namespace Amocrm\Repository;

use Amocrm\AmocrmException;
use Amocrm\Client;

/** @see https://www.amocrm.ru/developers/content/crm_platform/calls-api */
class Call
{
	private Client $client;

	/**
	 * Принимает клиент amoCRM. Создаёт репозиторий звонков.
	 *
	 * Пример создания репозитория с готовым клиентом amoCRM
	 *
	 *     $calls = new \Amocrm\Repository\Call($client);
	 *
	 * @param Client $client Настроенный HTTP-клиент с доменом аккаунта и токеном amoCRM.
	 */
	public function __construct(Client $client)
	{
		$this->client = $client;
	}

	/**
	 * Регистрирует звонки через POST /api/v4/calls, до 250 за запрос.
	 * amoCRM выбирает карточку по последним 10 цифрам номера телефона.
	 * Если подходящей карточки нет, звонок не будет добавлен.
	 *
	 * Пример регистрации входящего звонка, по которому состоялся разговор
	 *
	 * 	$created = $calls->create([
	 * 		[
	 * 			'phone' => '+79990000000',
	 * 			'direction' => 'inbound',
	 * 			'duration' => 120,
	 * 			'source' => 'my-telephony',
	 * 			'call_status' => 4,
	 * 		],
	 * 	]);
	 *
	 * Помимо обязательных полей можно передать uniq, call_responsible (ID, номер или имя), call_result,
	 * responsible_user_id и request_id. call_status принимает 1–7, например 4 означает состоявшийся разговор,
	 * а 6 — «не дозвонился». entity_type в ответе — строка.
	 *
	 * Пример результата в PHP. Показаны основные поля.
	 *
	 * 	[
	 * 		[
	 * 			'id' => 705,
	 * 			'entity_id' => 20,
	 * 			'entity_type' => 'contact',
	 * 			'request_id' => '0',
	 * 		],
	 * 	]
	 *
	 * @param array $data Список звонков. Для каждого укажите phone, direction (inbound или outbound),
	 *                    duration в секундах и source. Ссылку на запись можно передать в link.
	 * @return array[] Добавленные звонки с ID примечания (id), ID и типом карточки (entity_id и entity_type).
	 *                 Пустой вход возвращает [].
	 * @throws AmocrmException При ошибке запроса или если часть звонков не добавлена. Ответ amoCRM будет в сообщении.
	 *                         Уже принятые звонки могут быть сохранены.
	 */
	public function create(array $data): array
	{
		// Отправляем порции и собираем добавленные звонки из ответов API.
		$result = [];

		foreach (array_chunk($data, 250) as $batch) {
			$response = $this->client->request('POST', '/api/v4/calls', $batch);
			$calls = $response['_embedded']['calls'] ?? [];

			// При частичном успехе amoCRM может вернуть ошибки вместе с добавленными звонками.
			if (!empty($response['errors']) || count($calls) < count($batch)) {
				throw new AmocrmException(
					'POST /api/v4/calls: amoCRM не добавила все звонки. Ответ: ' . json_encode($response, JSON_UNESCAPED_UNICODE)
				);
			}

			foreach ($calls as $call) {
				$result[] = $call;
			}
		}

		return $result;
	}
}
