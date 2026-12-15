<?php

namespace spec\Ivoz\Provider\Domain\Model\User;

use Ivoz\Provider\Domain\Model\Company\CompanyDto;
use Ivoz\Provider\Domain\Model\Company\CompanyInterface;
use Ivoz\Provider\Domain\Model\Timezone\TimezoneDto;
use Ivoz\Provider\Domain\Model\Timezone\TimezoneInterface;
use Ivoz\Provider\Domain\Model\User\User;
use Ivoz\Provider\Domain\Model\User\UserDto;
use PhpSpec\ObjectBehavior;
use spec\DtoToEntityFakeTransformer;
use spec\HelperTrait;

class UserSpec extends ObjectBehavior
{
    use HelperTrait;

    private const STRONG_PASSWORD = 'Str0ng-Passw0rd';

    /**
     * @var UserDto
     */
    protected $dto;

    protected $company;
    protected $timezone;
    protected $transformer;

    function let()
    {
        $this->company = $this->getTestDouble(
            CompanyInterface::class,
            true
        );
        $this->company->getType()->willReturn(CompanyInterface::TYPE_VPBX);

        $this->timezone = $this->getTestDouble(
            TimezoneInterface::class,
            true
        );

        $companyDto = new CompanyDto();
        $timeZoneDto = new TimezoneDto();

        $this->dto = $dto = new UserDto();
        $dto
            ->setName('Name')
            ->setLastname('lastname')
            ->setActive(true)
            ->setEmail('test@irontec.com')
            ->setPass(self::STRONG_PASSWORD)
            ->setCompany($companyDto)
            ->setTimezone($timeZoneDto);

        $this->transformer = new DtoToEntityFakeTransformer([
            [$companyDto, $this->company->reveal()],
            [$timeZoneDto, $this->timezone->reveal()],
        ]);

        $this->beConstructedThrough(
            'fromDto',
            [$dto, $this->transformer]
        );
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(User::class);
    }

    function it_throws_exception_on_userweb_access_without_password()
    {
        $dto = clone $this->dto;
        $dto
            ->setActive(true)
            ->setEmail('test@irontec.com')
            ->setPass(null);

        $this
            ->shouldThrow('DomainException')
            ->during(
                'fromDto',
                [$dto, $this->transformer]
            );
    }

    function it_rejects_weak_passwords_on_creation()
    {
        $this->dto->setPass('changeme');

        $this
            ->shouldThrow(new \DomainException(
                'Password must have: at least 12 characters, an uppercase letter, a number, a symbol',
                400
            ))
            ->duringInstantiation();
    }

    function it_rejects_weak_passwords_on_update()
    {
        $dto = (clone $this->dto)->setPass('Str0ngPassw0rd');

        $this
            ->shouldThrow(new \DomainException('Password must have: a symbol', 400))
            ->during('updateFromDto', [$dto, $this->transformer]);
    }

    function it_accepts_strong_passwords()
    {
        $dto = (clone $this->dto)->setPass('An0ther-Passw0rd');

        $this->updateFromDto($dto, $this->transformer);

        $this
            ->getPass()
            ->shouldStartWith('$2a$08$');
    }

    function it_allows_users_without_password()
    {
        $dto = (clone $this->dto)
            ->setActive(false)
            ->setPass(null);

        $this->updateFromDto($dto, $this->transformer);

        $this->getPass()->shouldReturn(null);
    }
}
