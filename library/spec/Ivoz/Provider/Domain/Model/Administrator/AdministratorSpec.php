<?php

namespace spec\Ivoz\Provider\Domain\Model\Administrator;

use Ivoz\Provider\Domain\Model\Administrator\Administrator;
use Ivoz\Provider\Domain\Model\Administrator\AdministratorDto;
use Ivoz\Provider\Domain\Model\Brand\BrandDto;
use Ivoz\Provider\Domain\Model\Brand\BrandInterface;
use Ivoz\Provider\Domain\Model\Company\CompanyDto;
use Ivoz\Provider\Domain\Model\Company\CompanyInterface;
use Ivoz\Provider\Domain\Model\Timezone\TimezoneDto;
use Ivoz\Provider\Domain\Model\Timezone\TimezoneInterface;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use spec\HelperTrait;
use spec\DtoToEntityFakeTransformer;

class AdministratorSpec extends ObjectBehavior
{
    use HelperTrait;

    private const STRONG_PASSWORD = 'Str0ng-Passw0rd';

    /**
     * @var BrandInterface
     */
    protected $brand;

    /**
     * @var CompanyInterface
     */
    protected $company;

    /**
     * @var TimezoneInterface
     */
    protected $timezone;

    /**
     * @var AdministratorDto
     */
    protected $dto;

    /**
     * @var DtoToEntityFakeTransformer
     */
    private $transformer;

    function let(
        BrandInterface $brand,
        CompanyInterface $company,
        TimezoneInterface $timezone
    ) {
        $brandDto = new BrandDto();
        $this->brand = $brand;

        $companyDto = new CompanyDto();
        $this->company = $company;

        $timezoneDto = new TimezoneDto();
        $this->timezone = $timezone;

        $this->dto = $dto = new AdministratorDto();
        $dto
            ->setUsername("admin")
            ->setPass(self::STRONG_PASSWORD)
            ->setEmail("admin@example.com")
            ->setActive(true)
            ->setName("admin")
            ->setLastname("ivozprovider")
            ->setBrand($brandDto)
            ->setCompany($companyDto)
            ->setTimezone($timezoneDto);

        $this->transformer = new DtoToEntityFakeTransformer([
            [$brandDto, $brand->getWrappedObject()],
            [$companyDto, $company->getWrappedObject()],
            [$timezoneDto, $timezone->getWrappedObject()],
        ]);

        $this->beConstructedThrough(
            'fromDto',
            [$dto, $this->transformer]
        );
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(Administrator::class);
    }

    function it_tells_if_its_a_super_admins()
    {
        $this
            ->dto
            ->setBrand(null);

        $this
            ->dto
            ->setCompany(null);

        $this
            ->isSuperAdmin()
            ->shouldReturn(true);
    }

    function it_rejects_passwords_shorter_than_12_characters()
    {
        $this->shouldThrowWeakPassword('Sh0rt-pass', 'at least 12 characters');
    }

    function it_rejects_passwords_without_lowercase_letters()
    {
        $this->shouldThrowWeakPassword('STR0NG-PASSW0RD', 'a lowercase letter');
    }

    function it_rejects_passwords_without_uppercase_letters()
    {
        $this->shouldThrowWeakPassword('str0ng-passw0rd', 'an uppercase letter');
    }

    function it_rejects_passwords_without_numbers()
    {
        $this->shouldThrowWeakPassword('Strong-Password', 'a number');
    }

    function it_rejects_passwords_without_symbols()
    {
        $this->shouldThrowWeakPassword('Str0ngPassw0rd', 'a symbol');
    }

    function it_accepts_non_ascii_letters_and_numbers()
    {
        $dto = (clone $this->dto)->setPass('Ñandú-Çirö-١٢');

        $this
            ->shouldNotThrow()
            ->during('updateFromDto', [$dto, $this->transformer]);
    }

    function it_does_not_count_whitespace_as_a_symbol()
    {
        $this->shouldThrowWeakPassword("Str0ng Pass\tw0rd", 'a symbol');
    }

    function it_lists_every_rule_the_password_breaks()
    {
        $this->shouldThrowWeakPassword(
            'weak',
            'at least 12 characters, an uppercase letter, a number, a symbol'
        );
    }

    function it_rejects_weak_passwords_on_creation()
    {
        $this->dto->setPass('weak');

        $this->shouldThrow(\DomainException::class)->duringInstantiation();
    }

    function it_allows_an_empty_password()
    {
        $dto = (clone $this->dto)->setPass(null);

        $this->updateFromDto($dto, $this->transformer);

        $this->getPass()->shouldReturn(null);
    }

    function it_does_not_apply_the_policy_to_internal_administrators()
    {
        $this->dto
            ->setInternal(true)
            ->setPass('[internal]');

        $this->shouldNotThrow()->duringInstantiation();
    }

    private function shouldThrowWeakPassword(string $password, string $failedRules): void
    {
        $dto = (clone $this->dto)->setPass($password);

        $this
            ->shouldThrow(new \DomainException('Password must have: ' . $failedRules, 400))
            ->during('updateFromDto', [$dto, $this->transformer]);
    }
}
