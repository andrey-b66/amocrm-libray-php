<?php

declare(strict_types=1);

namespace Amocrm;

use Amocrm\Repository\Account;
use Amocrm\Repository\Call;
use Amocrm\Repository\Catalog;
use Amocrm\Repository\Company;
use Amocrm\Repository\Contact;
use Amocrm\Repository\Customer;
use Amocrm\Repository\CustomerSegment;
use Amocrm\Repository\CustomerStatus;
use Amocrm\Repository\CustomField;
use Amocrm\Repository\CustomFieldGroup;
use Amocrm\Repository\Event;
use Amocrm\Repository\Lead;
use Amocrm\Repository\Link;
use Amocrm\Repository\Note;
use Amocrm\Repository\Pipeline;
use Amocrm\Repository\PipelineStatus;
use Amocrm\Repository\Role;
use Amocrm\Repository\Tag;
use Amocrm\Repository\Task;
use Amocrm\Repository\Unsorted;
use Amocrm\Repository\User;

class Amocrm
{
	private Client $client;

	/**
	 * Принимает домен аккаунта и долгосрочный токен. Создаёт фасад с общим клиентом API.
	 *
	 * Пример подключения к своему аккаунту
	 *
	 *     $amocrm = new \Amocrm\Amocrm('mycompany.amocrm.ru', $longLivedToken);
	 *
	 * @param string $domain Домен аккаунта без https:// и без завершающего слеша, например mycompany.amocrm.ru.
	 * @param string $longLivedToken Долгосрочный токен интеграции без префикса Bearer.
	 * @throws AmocrmException Если домен некорректен или токен пустой.
	 */
	public function __construct(string $domain, string $longLivedToken)
	{
		$this->client = new Client($domain, $longLivedToken);
	}

	/**
	 * Принимает вызов без аргументов. Возвращает репозиторий сделок.
	 *
	 * Пример получения репозитория сделок
	 *
	 *     $leads = $amocrm->leads();
	 *
	 * @return Lead Репозиторий с общим клиентом фасада.
	 */
	public function leads(): Lead
	{
		return new Lead($this->client);
	}

	/**
	 * Возвращает репозиторий заявок в «Неразобранном».
	 *
	 *     $unsorted = $amocrm->unsorted();
	 *
	 * Вызов без аргументов.
	 * @return Unsorted Репозиторий с общим клиентом фасада.
	 */
	public function unsorted(): Unsorted
	{
		return new Unsorted($this->client);
	}

	/**
	 * Возвращает репозиторий воронок сделок.
	 *
	 *     $pipelines = $amocrm->pipelines();
	 *
	 * Вызов без аргументов.
	 * @return Pipeline Репозиторий с общим клиентом фасада.
	 */
	public function pipelines(): Pipeline
	{
		return new Pipeline($this->client);
	}

	/**
	 * Возвращает репозиторий этапов указанной воронки сделок.
	 *
	 *     $statuses = $amocrm->pipelineStatuses(13513);
	 *
	 * @param int $pipelineId ID воронки сделок.
	 * @return PipelineStatus Репозиторий с общим клиентом фасада.
	 */
	public function pipelineStatuses(int $pipelineId): PipelineStatus
	{
		return new PipelineStatus($this->client, $pipelineId);
	}

	/**
	 * Возвращает репозиторий контактов.
	 *
	 * Пример получения репозитория контактов
	 *
	 *     $contacts = $amocrm->contacts();
	 *
	 * Вызов без аргументов.
	 * @return Contact Репозиторий с общим клиентом фасада.
	 */
	public function contacts(): Contact
	{
		return new Contact($this->client);
	}

	/**
	 * Возвращает репозиторий компаний.
	 *
	 * Пример получения репозитория компаний
	 *
	 *     $companies = $amocrm->companies();
	 *
	 * Вызов без аргументов.
	 * @return Company Репозиторий с общим клиентом фасада.
	 */
	public function companies(): Company
	{
		return new Company($this->client);
	}

	/**
	 * Возвращает репозиторий задач.
	 *
	 * Пример получения репозитория задач
	 *
	 *     $tasks = $amocrm->tasks();
	 *
	 * Вызов без аргументов.
	 * @return Task Репозиторий с общим клиентом фасада.
	 */
	public function tasks(): Task
	{
		return new Task($this->client);
	}

	/**
	 * Возвращает репозиторий связей сущностей.
	 *
	 * Пример получения репозитория связей
	 *
	 *     $links = $amocrm->links();
	 *
	 * Вызов без аргументов.
	 * @return Link Репозиторий с общим клиентом фасада.
	 */
	public function links(): Link
	{
		return new Link($this->client);
	}

	/**
	 * Возвращает репозиторий списков и их элементов.
	 *
	 * Пример получения репозитория списков
	 *
	 *     $catalogs = $amocrm->catalogs();
	 *
	 * Вызов без аргументов.
	 * @return Catalog Репозиторий с общим клиентом фасада.
	 */
	public function catalogs(): Catalog
	{
		return new Catalog($this->client);
	}

	/**
	 * Возвращает репозиторий параметров аккаунта.
	 *
	 * Пример получения основных данных аккаунта
	 *
	 *     $info = $amocrm->account()->get();
	 *
	 * Вызов без аргументов.
	 * @return Account Репозиторий с общим клиентом фасада.
	 */
	public function account(): Account
	{
		return new Account($this->client);
	}

	/**
	 * Возвращает репозиторий тегов.
	 *
	 * Пример получения репозитория тегов
	 *
	 *     $tags = $amocrm->tags();
	 *
	 * Вызов без аргументов.
	 * @return Tag Репозиторий с общим клиентом фасада.
	 */
	public function tags(): Tag
	{
		return new Tag($this->client);
	}

	/**
	 * Возвращает репозиторий событий аккаунта.
	 *
	 * Пример получения репозитория событий
	 *
	 *     $events = $amocrm->events();
	 *
	 * Вызов без аргументов.
	 * @return Event Репозиторий с общим клиентом фасада.
	 */
	public function events(): Event
	{
		return new Event($this->client);
	}

	/**
	 * Возвращает репозиторий примечаний.
	 *
	 * Пример получения репозитория примечаний
	 *
	 *     $notes = $amocrm->notes();
	 *
	 * Вызов без аргументов.
	 * @return Note Репозиторий с общим клиентом фасада.
	 */
	public function notes(): Note
	{
		return new Note($this->client);
	}

	/**
	 * Возвращает репозиторий звонков.
	 *
	 * Пример получения репозитория звонков
	 *
	 *     $calls = $amocrm->calls();
	 *
	 * Вызов без аргументов.
	 * @return Call Репозиторий с общим клиентом фасада.
	 */
	public function calls(): Call
	{
		return new Call($this->client);
	}

	/**
	 * Возвращает репозиторий пользователей.
	 *
	 * Пример получения репозитория пользователей
	 *
	 *     $users = $amocrm->users();
	 *
	 * Вызов без аргументов.
	 * @return User Репозиторий с общим клиентом фасада.
	 */
	public function users(): User
	{
		return new User($this->client);
	}

	/**
	 * Возвращает репозиторий ролей пользователей.
	 *
	 * Пример получения репозитория ролей
	 *
	 *     $roles = $amocrm->roles();
	 *
	 * Вызов без аргументов.
	 * @return Role Репозиторий с общим клиентом фасада.
	 */
	public function roles(): Role
	{
		return new Role($this->client);
	}

	/**
	 * Возвращает репозиторий покупателей.
	 *
	 * Пример получения репозитория покупателей
	 *
	 *     $customers = $amocrm->customers();
	 *
	 * Вызов без аргументов.
	 * @return Customer Репозиторий с общим клиентом фасада.
	 */
	public function customers(): Customer
	{
		return new Customer($this->client);
	}

	/**
	 * Возвращает репозиторий статусов покупателей.
	 *
	 *     $statuses = $amocrm->customerStatuses();
	 *
	 * Вызов без аргументов.
	 * @return CustomerStatus Репозиторий с общим клиентом фасада.
	 */
	public function customerStatuses(): CustomerStatus
	{
		return new CustomerStatus($this->client);
	}

	/**
	 * Возвращает репозиторий сегментов покупателей.
	 *
	 *     $segments = $amocrm->customerSegments();
	 *
	 * Вызов без аргументов.
	 * @return CustomerSegment Репозиторий с общим клиентом фасада.
	 */
	public function customerSegments(): CustomerSegment
	{
		return new CustomerSegment($this->client);
	}

	/**
	 * Возвращает репозиторий дополнительных полей указанной сущности.
	 *
	 *     $leadFields = $amocrm->customFields('leads');
	 *     $catalogFields = $amocrm->customFields('catalogs/1095');
	 *
	 * @param string $entity Путь сущности: leads, contacts, companies, customers, customers/segments или catalogs/{catalog_id}.
	 * @return CustomField Репозиторий с общим клиентом фасада.
	 */
	public function customFields(string $entity): CustomField
	{
		return new CustomField($this->client, $entity);
	}

	/**
	 * Возвращает репозиторий групп дополнительных полей указанной сущности.
	 *
	 *     $groups = $amocrm->customFieldGroups('leads');
	 *
	 * @param string $entity Путь сущности: leads, contacts, companies или customers.
	 * @return CustomFieldGroup Репозиторий с общим клиентом фасада.
	 */
	public function customFieldGroups(string $entity): CustomFieldGroup
	{
		return new CustomFieldGroup($this->client, $entity);
	}
}
