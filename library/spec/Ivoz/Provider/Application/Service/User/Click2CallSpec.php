<?php

namespace spec\Ivoz\Provider\Application\Service\User;

use Ivoz\Ast\Domain\Model\PsEndpoint\PsEndpointInterface;
use Ivoz\Provider\Application\Service\User\Click2Call;
use Ivoz\Provider\Domain\Model\Brand\BrandInterface;
use Ivoz\Provider\Domain\Model\Company\CompanyInterface;
use Ivoz\Provider\Domain\Model\Extension\ExtensionInterface;
use Ivoz\Provider\Domain\Model\Feature\Feature;
use Ivoz\Provider\Domain\Model\Terminal\TerminalInterface;
use Ivoz\Provider\Domain\Model\User\UserInterface;
use Ivoz\Provider\Domain\Service\Click2Call\ApplicationServerResolverInterface;
use Ivoz\Provider\Domain\Service\Click2Call\CallOriginatorInterface;
use Ivoz\Provider\Domain\Service\Click2Call\Click2CallOriginate;
use Ivoz\Provider\Domain\Service\Click2Call\Click2CallTimeoutException;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Psr\Log\LoggerInterface;

class Click2CallSpec extends ObjectBehavior
{
    protected $resolver;
    protected $originator;
    protected $logger;
    protected $user;
    protected $company;
    protected $terminal;
    protected $extension;

    public function let(
        ApplicationServerResolverInterface $resolver,
        CallOriginatorInterface $originator,
        LoggerInterface $logger,
        UserInterface $user,
        CompanyInterface $company,
        BrandInterface $brand,
        TerminalInterface $terminal,
        PsEndpointInterface $psEndpoint,
        ExtensionInterface $extension
    ) {
        $this->resolver = $resolver;
        $this->originator = $originator;
        $this->logger = $logger;
        $this->user = $user;
        $this->company = $company;
        $this->terminal = $terminal;
        $this->extension = $extension;

        $brand->getId()->willReturn(1);
        $company->getId()->willReturn(2);
        $company->getBrand()->willReturn($brand);
        $company
            ->hasFeatureByIden(Feature::CLICK2CALL_IDEN)
            ->willReturn(true);

        $psEndpoint->getSorceryId()->willReturn('b1c2t3_alice');
        $terminal->getPsEndpoint()->willReturn($psEndpoint);
        $extension->getNumber()->willReturn('101');

        $user->getId()->willReturn(4);
        $user->getCompany()->willReturn($company);
        $user->getTerminal()->willReturn($terminal);
        $user->getExtension()->willReturn($extension);

        $resolver->resolveHost(2)->willReturn('10.10.0.5');

        $this->beConstructedWith(
            $resolver,
            $originator,
            $logger
        );
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(Click2Call::class);
    }

    function it_is_forbidden_without_click2call_feature()
    {
        $this
            ->company
            ->hasFeatureByIden(Feature::CLICK2CALL_IDEN)
            ->willReturn(false);

        $this->shouldNotOriginate();

        $this
            ->shouldThrow(new \DomainException('Click2call feature is not enabled', 403))
            ->during('execute', [$this->user, '600123123', microtime(true)]);
    }

    function it_is_forbidden_without_terminal()
    {
        $this->user->getTerminal()->willReturn(null);
        $this->shouldNotOriginate();

        $this
            ->shouldThrow(new \DomainException('User has no terminal', 403))
            ->during('execute', [$this->user, '600123123', microtime(true)]);
    }

    function it_is_forbidden_with_a_terminal_without_endpoint()
    {
        $this->terminal->getPsEndpoint()->willReturn(null);
        $this->shouldNotOriginate();

        $this
            ->shouldThrow(new \DomainException('User has no terminal', 403))
            ->during('execute', [$this->user, '600123123', microtime(true)]);
    }

    function it_is_forbidden_without_extension()
    {
        $this->user->getExtension()->willReturn(null);
        $this->shouldNotOriginate();

        $this
            ->shouldThrow(new \DomainException('User has no extension', 403))
            ->during('execute', [$this->user, '600123123', microtime(true)]);
    }

    function it_rejects_an_empty_destination()
    {
        $this->shouldRejectDestination('');
    }

    function it_rejects_a_destination_longer_than_32_characters()
    {
        $this->shouldRejectDestination(str_repeat('1', 33));
    }

    function it_rejects_a_destination_with_other_characters()
    {
        $this->shouldRejectDestination('600 123 123');
        $this->shouldRejectDestination('600123123#');
        $this->shouldRejectDestination('sip:alice@example.com');
        $this->shouldRejectDestination("600123123\n");
    }

    function it_originates_the_call_in_the_company_application_server()
    {
        $this
            ->originator
            ->originate(
                '10.10.0.5',
                Argument::that(function (Click2CallOriginate $originate) {
                    $iden = $originate->getChannelId();

                    return
                        preg_match('/^[A-Za-z0-9]{16}$/', $iden) === 1
                        && $originate->getChannel() === 'Local/101@click2dial-user/n'
                        && $originate->getExten() === '+34600123123'
                        && $originate->getContext() === 'click2dial-target'
                        && $originate->getPriority() === 1
                        && $originate->getCallerId() === '101'
                        && $originate->getTimeoutMs() === 30000
                        && $originate->getOtherChannelId() === $iden . '-2'
                        && $originate->getVariables() === [
                            'C2DENDPOINT' => 'b1c2t3_alice',
                            'ORIGINATE_EXTEN' => '+34600123123',
                            'DIAL_TIMEOUT' => '30',
                            'MAX_DURATION' => '10800000',
                            'DIAL_DEF_OPTS' => '',
                            'DIAL_OPTS' => '',
                            '__BRANDID' => '1',
                            '__COMPANYID' => '2',
                            '__CLICK2DIALIDEN' => $iden,
                        ];
                }),
                Argument::type('float')
            )
            ->shouldBeCalledOnce();

        $this
            ->execute($this->user, '+34600123123', microtime(true))
            ->shouldMatch('/^[A-Za-z0-9]{16}$/');
    }

    function it_returns_the_iden_sent_to_the_application_server()
    {
        $sentIden = null;
        $this
            ->originator
            ->originate(Argument::cetera())
            ->will(function (array $args) use (&$sentIden) {
                $sentIden = $args[1]->getChannelId();
            });

        $iden = $this->execute($this->user, '600123123', microtime(true));

        $iden->shouldBe($sentIden);
    }

    function it_gives_the_originate_twenty_seconds_since_the_request_started()
    {
        $startedAt = microtime(true) - 3;

        $this
            ->originator
            ->originate('10.10.0.5', Argument::any(), $startedAt + 20)
            ->shouldBeCalledOnce();

        $this->execute($this->user, '600123123', $startedAt);
    }

    function it_generates_a_new_iden_for_each_call()
    {
        $first = $this->execute($this->user, '600123123', microtime(true))->getWrappedObject();
        $second = $this->execute($this->user, '600123123', microtime(true));

        $second->shouldNotBe($first);
    }

    function it_is_unavailable_when_the_proxy_has_no_application_server_for_the_company()
    {
        $this->resolver->resolveHost(2)->willReturn(null);
        $this->shouldNotOriginate();

        $this
            ->shouldThrow(new \DomainException('No application server available for this company yet', 503))
            ->during('execute', [$this->user, '600123123', microtime(true)]);
    }

    function it_times_out_when_the_proxy_does_not_answer()
    {
        $this
            ->resolver
            ->resolveHost(2)
            ->willThrow(new Click2CallTimeoutException('timed out'));
        $this->shouldNotOriginate();
        $this->logger->error(Argument::containingString('timed out'))->shouldBeCalled();

        $this
            ->shouldThrow(new \DomainException('Timeout originating the call', 504))
            ->during('execute', [$this->user, '600123123', microtime(true)]);
    }

    function it_fails_when_the_proxy_request_fails()
    {
        $this
            ->resolver
            ->resolveHost(2)
            ->willThrow(new \RuntimeException('connection refused'));
        $this->shouldNotOriginate();
        $this->logger->error(Argument::containingString('connection refused'))->shouldBeCalled();

        $this
            ->shouldThrow(new \DomainException('Could not originate the call', 502))
            ->during('execute', [$this->user, '600123123', microtime(true)]);
    }

    function it_does_not_originate_when_a_slow_proxy_exhausts_the_deadline()
    {
        $startedAt = microtime(true) - 19.97;
        $this
            ->resolver
            ->resolveHost(2)
            ->will(function () {
                usleep(50000);

                return '10.10.0.5';
            });
        $this->shouldNotOriginate();
        $this->logger->error(Argument::any())->shouldBeCalled();

        $this
            ->shouldThrow(new \DomainException('Timeout originating the call', 504))
            ->during('execute', [$this->user, '600123123', $startedAt]);
    }

    function it_times_out_when_the_application_server_does_not_answer_in_time()
    {
        $this
            ->originator
            ->originate(Argument::cetera())
            ->willThrow(new Click2CallTimeoutException('ami timed out'));
        $this->logger->error(Argument::containingString('ami timed out'))->shouldBeCalled();

        $this
            ->shouldThrow(new \DomainException('Timeout originating the call', 504))
            ->during('execute', [$this->user, '600123123', microtime(true)]);
    }

    function it_fails_when_the_application_server_rejects_the_call()
    {
        $this
            ->originator
            ->originate(Argument::cetera())
            ->willThrow(new \RuntimeException('originate rejected'));
        $this->logger->error(Argument::containingString('originate rejected'))->shouldBeCalled();

        $this
            ->shouldThrow(new \DomainException('Could not originate the call', 502))
            ->during('execute', [$this->user, '600123123', microtime(true)]);
    }

    private function shouldRejectDestination(string $destination): void
    {
        $this->shouldNotOriginate();

        $this
            ->shouldThrow(new \DomainException('Invalid destination', 400))
            ->during('execute', [$this->user, $destination, microtime(true)]);
    }

    private function shouldNotOriginate(): void
    {
        $this
            ->originator
            ->originate(Argument::cetera())
            ->shouldNotBeCalled();
    }
}
