<?php

namespace spec\Ivoz\Kam\Infrastructure\Kamailio;

use Graze\GuzzleHttp\JsonRpc\Message\Request;
use Graze\GuzzleHttp\JsonRpc\Message\Response;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\ServerException;
use GuzzleHttp\Psr7\Response as HttpResponse;
use Ivoz\Kam\Infrastructure\Kamailio\ApplicationServerResolver;
use Ivoz\Kam\Infrastructure\Kamailio\RpcClient;
use Ivoz\Provider\Domain\Service\Click2Call\ApplicationServerResolverInterface;
use Ivoz\Provider\Domain\Service\Click2Call\Click2CallTimeoutException;
use PhpSpec\ObjectBehavior;

class ApplicationServerResolverSpec extends ObjectBehavior
{
    protected $rpcClient;
    protected $request;

    public function let(
        RpcClient $rpcClient
    ) {
        $this->rpcClient = $rpcClient;
        $this->request = new Request('POST', '/');

        $rpcClient
            ->request(1, 'htable.get', ['AsPerCompanyId', '2'])
            ->willReturn($this->request);

        $this->beConstructedWith($rpcClient);
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(ApplicationServerResolver::class);
        $this->shouldImplement(ApplicationServerResolverInterface::class);
    }

    function it_takes_the_host_of_the_cached_sip_uri()
    {
        $this->respondWithValue('sip:10.10.0.5:6060');

        $this->resolveHost(2)->shouldBe('10.10.0.5');
    }

    function it_takes_the_host_of_a_sip_uri_without_port()
    {
        $this->respondWithValue('sip:10.10.0.5');

        $this->resolveHost(2)->shouldBe('10.10.0.5');
    }

    function it_drops_the_uri_parameters()
    {
        $this->respondWithValue('sip:10.10.0.5:6060;transport=tcp');

        $this->resolveHost(2)->shouldBe('10.10.0.5');
    }

    function it_takes_the_host_of_a_sips_uri()
    {
        $this->respondWithValue('sips:as1.example.com:5061');

        $this->resolveHost(2)->shouldBe('as1.example.com');
    }

    function it_keeps_ipv6_hosts_in_brackets()
    {
        $this->respondWithValue('sip:[2001:db8::5]:6060');

        $this->resolveHost(2)->shouldBe('[2001:db8::5]');
    }

    function it_returns_null_when_the_company_is_not_cached()
    {
        $this->respondWithServerError(
            '{"jsonrpc":"2.0","error":{"code":500,"message":"Key name doesn\'t exist in htable."},"id":1}'
        );

        $this->resolveHost(2)->shouldBe(null);
    }

    function it_fails_on_any_other_rpc_error()
    {
        $this->respondWithServerError(
            '{"jsonrpc":"2.0","error":{"code":500,"message":"No such htable"},"id":1}'
        );

        $this
            ->shouldThrow(\RuntimeException::class)
            ->during('resolveHost', [2]);
    }

    function it_fails_on_a_server_error_without_rpc_error()
    {
        $this->respondWithServerError('<html>Internal Server Error</html>');

        $this
            ->shouldThrow(\RuntimeException::class)
            ->during('resolveHost', [2]);
    }

    function it_fails_on_an_unexpected_result()
    {
        $this->respond('{"jsonrpc":"2.0","result":{},"id":1}');

        $this
            ->shouldThrow(\RuntimeException::class)
            ->during('resolveHost', [2]);
    }

    function it_reports_timeouts()
    {
        $this
            ->rpcClient
            ->send($this->request)
            ->willThrow(
                new ConnectException('cURL error 28', $this->request, null, ['errno' => 28])
            );

        $this
            ->shouldThrow(Click2CallTimeoutException::class)
            ->during('resolveHost', [2]);
    }

    function it_reports_connection_errors_as_failures()
    {
        $exception = new ConnectException('cURL error 7', $this->request, null, ['errno' => 7]);
        $this
            ->rpcClient
            ->send($this->request)
            ->willThrow($exception);

        $this
            ->shouldThrow($exception)
            ->during('resolveHost', [2]);
    }

    private function respondWithValue(string $value): void
    {
        $this->respond(
            json_encode([
                'jsonrpc' => '2.0',
                'result' => ['item' => ['name' => '2', 'value' => $value]],
                'id' => 1,
            ])
        );
    }

    private function respond(string $body): void
    {
        $this
            ->rpcClient
            ->send($this->request)
            ->willReturn(new Response(200, [], $body));
    }

    /**
     * Kamailio answers RPC errors with HTTP 500, which guzzle throws
     * before the JSON-RPC response is built
     */
    private function respondWithServerError(string $body): void
    {
        $this
            ->rpcClient
            ->send($this->request)
            ->willThrow(
                new ServerException(
                    'Server error',
                    $this->request,
                    new HttpResponse(500, [], $body)
                )
            );
    }
}
