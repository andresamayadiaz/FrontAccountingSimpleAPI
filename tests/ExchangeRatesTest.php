<?php

use GuzzleHttp\Client;

require_once(__DIR__ . '/TestConfig.php');

require_once(TEST_PATH . '/TestEnvironment.php');
require_once(TEST_PATH . '/Crud_Base.php');

const EXCHANGERATES_POST_DATA = array(
    'currency' => 'GBP',
    'rateBuy' => '1.1',
    'rateSell' => '1.2',
    'date' => '2018-06-25'
);

class ExchangeRatesTest extends Crud_Base
{
    private $postData = EXCHANGERATES_POST_DATA;
    
    private $putData;
    
    public function __construct()
    {
        $this->putData = $this->postData;
        $this->putData['rateBuy'] = '2.1';
        $this->putData['rateSell'] = '2.2';
        $this->putData['date'] = '2018-06-26';

        parent::__construct(
            '/modules/api/exchangerates/gbp/',
            'id',
            $this->postData,
            $this->putData
        );
    }

    // 	public function testCRUD_Ok();

    public function testLegacyExratesNoRateOk()
    {
        $client = TestEnvironment::client();

        // The fixture stores no exchange rates for EUR.
        $response = $client->get('/modules/api/exrates/EUR', array(
            'headers' => TestEnvironment::headers()
        ));
        $this->assertEquals('200', $response->getStatusCode());
        $result = json_decode($response->getBody());

        $expected = new stdClass();
        $expected->curr_abrev = 'EUR';
        $expected->rate = 0;
        $expected->date = date('Y-m-d');
        $this->assertEquals($expected, $result);
    }
}
