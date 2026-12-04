<?php
namespace FAAPI;

$path_to_root = "../..";

include_once($path_to_root . "/taxes/db/item_tax_types_db.inc");
include_once($path_to_root . "/taxes/db/tax_types_db.inc");

/**
 * @SWG\Definition(
 *   definition="ItemTaxType",
 *   type="object",
 *   description="An item tax type, as set on inventory items and item categories",
 *   @SWG\Property(property="id", type="integer", example="1"),
 *   @SWG\Property(property="name", type="string", example="Regular"),
 *   @SWG\Property(property="exempt", type="integer", example="0",
 *     description="1 if items of this type are exempt from all taxes"
 *   )
 * )
 *
 * @SWG\Definition(
 *   definition="TaxType",
 *   type="object",
 *   description="A tax type: a tax rate and the GL accounts it posts to",
 *   @SWG\Property(property="id", type="integer", example="1"),
 *   @SWG\Property(property="name", type="string", example="Tax"),
 *   @SWG\Property(property="rate", type="number", example="5",
 *     description="Rate in percent"
 *   ),
 *   @SWG\Property(property="sales_gl_code", type="string", example="2150"),
 *   @SWG\Property(property="purchasing_gl_code", type="string", example="2150"),
 *   @SWG\Property(property="inactive", type="integer", example="0"),
 *   @SWG\Property(property="SalesAccountName", type="string", example="Sales Tax"),
 *   @SWG\Property(property="PurchasingAccountName", type="string", example="Sales Tax")
 * )
 */
class TaxTypes
{
    /**
     * @SWG\Get(
     *   path="/taxtypes",
     *   summary="List item tax types",
     *   description="Paged by RESULTS_PER_PAGE (2, set in index.php). Without page, the first page is returned.",
     *   tags={"taxtypes"},
     *   operationId="listItemTaxTypes",
     *   produces={"application/json"},
     *   @SWG\Parameter(
     *     description="1-based page number, defaults to 1",
     *     in="query",
     *     name="page",
     *     required=false,
     *     type="integer"
     *   ),
     *   @SWG\Response(
     *     response=200,
     *     description="successful operation",
     *     @SWG\Schema(
     *       type="array",
     *       @SWG\Items(ref="#/definitions/ItemTaxType")
     *     )
     *   ),
     *   deprecated=false
     * )
     */
    public function get($rest)
    {
        $req = $rest->request();

        $page = $req->get("page");

        if ($page == null) {
            $this->taxtypes_all();
        } else {
            // If page = 1 the value will be 0, if page = 2 the value will be 1, ...
            $from = -- $page * RESULTS_PER_PAGE;
            $this->taxtypes_all($from);
        }
    }

    /**
     * @SWG\Get(
     *   path="/taxtypes/{id}",
     *   summary="Get tax type by id",
     *   description="Note that this returns a tax type (rate and GL accounts), not an item tax type as listed by /taxtypes, even though the ids look alike. An unknown id returns an empty array.",
     *   tags={"taxtypes"},
     *   operationId="getTaxType",
     *   produces={"application/json"},
     *   @SWG\Parameter(
     *     description="ID of the tax type",
     *     in="path",
     *     name="id",
     *     required=true,
     *     type="integer"
     *   ),
     *   @SWG\Response(
     *     response=200,
     *     description="successful operation",
     *     @SWG\Schema(ref="#/definitions/TaxType")
     *   ),
     *   deprecated=false
     * )
     */
    public function getById($rest, $id)
    {
        $taxType = get_tax_type($id);
        if (!$taxType) {
            $taxType = array();
        }
        api_success_response(json_encode(\api_ensureAssociativeArray($taxType)));
    }

    private function taxtypes_all($from = null)
    {
        if ($from == null) {
            $from = 0;
        }

        $sql = "SELECT * FROM " . TB_PREF . "item_tax_types LIMIT " . $from . ", " . RESULTS_PER_PAGE;

        $query = db_query($sql, "error");

        $info = array();

        while ($data = db_fetch($query, "error")) {
            $info[] = array(
                'id' => $data['id'],
                'name' => $data['name'],
                'exempt' => $data['exempt']
            );
        }

        api_success_response(json_encode($info));
    }
}
