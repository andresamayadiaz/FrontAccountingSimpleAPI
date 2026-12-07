<?php

require_once(__DIR__ . '/TestConfig.php');

require_once(TEST_PATH . '/TestEnvironment.php');
require_once(TEST_PATH . '/Crud_Base.php');
require_once(TEST_PATH . '/CategoryData.php');

class CategoryTest extends Crud_Base
{
    private $postData = CATEGORY_DATA;

    private $putData;

    public function __construct()
    {
        $this->putData = $this->postData;
        $this->putData['description'] = 'other description';

        parent::__construct(
            '/modules/api/category/',
            'category_id',
            $this->postData,
            $this->putData
        );
    }

    // 	public function testCRUD_Ok();

    public function testListPagedOk()
    {
        $client = TestEnvironment::client();

        $all = $this->getAll();
        $allIds = array();
        foreach ($all as $category) {
            $allIds[] = $category->category_id;
        }

        // Walk ?page=1, 2, ... until an empty page; together the pages hold
        // exactly the unpaged list.
        $pagedIds = array();
        $page = 0;
        do {
            $page++;
            $response = $client->get('/modules/api/category/?page=' . $page, array(
                'headers' => TestEnvironment::headers()
            ));
            $this->assertEquals('200', $response->getStatusCode());
            $result = json_decode($response->getBody());
            $this->assertIsArray($result);
            if ($page == 1) {
                $this->assertGreaterThan(0, count($result));
                $this->assertLessThan(count($all), count($result));
            }
            foreach ($result as $category) {
                $pagedIds[] = $category->category_id;
            }
        } while (count($result) > 0 && $page <= count($all));

        sort($allIds);
        sort($pagedIds);
        $this->assertEquals($allIds, $pagedIds);
    }
}
