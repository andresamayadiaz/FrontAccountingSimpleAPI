<?php
namespace FAAPI;

$path_to_root = "../..";

include_once($path_to_root . "/inventory/includes/db/items_category_db.inc");

/**
 * @SWG\Definition(
 *   definition="Category",
 *   type="object",
 *   description="An item category, holding the defaults given to new inventory items in it",
 *   @SWG\Property(property="category_id", type="integer", example="1",
 *     description="Assigned by FrontAccounting when the category is added"
 *   ),
 *   @SWG\Property(property="description", type="string", example="Components"),
 *   @SWG\Property(property="dflt_tax_type", type="integer", example="1",
 *     description="Item tax type id, see /taxtypes"
 *   ),
 *   @SWG\Property(property="dflt_units", type="string", example="each",
 *     description="Unit of measure abbreviation"
 *   ),
 *   @SWG\Property(property="dflt_mb_flag", type="string", example="B",
 *     description="B for purchased, M for manufactured, D for service"
 *   ),
 *   @SWG\Property(property="dflt_sales_act", type="string", example="4010",
 *     description="Sales GL account code"
 *   ),
 *   @SWG\Property(property="dflt_cogs_act", type="string", example="5010",
 *     description="Cost of goods sold GL account code"
 *   ),
 *   @SWG\Property(property="dflt_inventory_act", type="string", example="1510",
 *     description="Inventory GL account code"
 *   ),
 *   @SWG\Property(property="dflt_adjustment_act", type="string", example="5040",
 *     description="Inventory adjustments GL account code"
 *   ),
 *   @SWG\Property(property="dflt_wip_act", type="string", example="1530",
 *     description="Work in progress (assembly) GL account code"
 *   ),
 *   @SWG\Property(property="dflt_no_sale", type="integer", example="0",
 *     description="Read only. Always written as 0 by this API"
 *   )
 * )
 */
class Category
{
    /**
     * @SWG\Get(
     *   path="/category",
     *   summary="List item categories",
     *   tags={"category"},
     *   operationId="listCategories",
     *   produces={"application/json"},
     *   @SWG\Response(
     *     response=200,
     *     description="successful operation",
     *     @SWG\Schema(
     *       type="array",
     *       @SWG\Items(ref="#/definitions/Category")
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
            $this->category_all(null);
        } else {
            // If page = 1 the value will be 0, if page = 2 the value will be 1, ...
            $from = -- $page * RESULTS_PER_PAGE;
            $this->category_all($from);
        }
    }

    /**
     * @SWG\Get(
     *   path="/category/{id}",
     *   summary="Get item category by id",
     *   description="Returns every column of the category, including dflt_dim1, dflt_dim2, dflt_no_purchase and inactive. An unknown id returns an empty array.",
     *   tags={"category"},
     *   operationId="getCategory",
     *   produces={"application/json"},
     *   @SWG\Parameter(
     *     description="ID of the item category",
     *     in="path",
     *     name="id",
     *     required=true,
     *     type="integer"
     *   ),
     *   @SWG\Response(
     *     response=200,
     *     description="successful operation",
     *     @SWG\Schema(ref="#/definitions/Category")
     *   ),
     *   deprecated=false
     * )
     */
    public function getById($rest, $id)
    {
        $catego = get_item_category($id);
        api_success_response(json_encode(api_ensureAssociativeArray($catego)));
    }

    /**
     * @SWG\Post(
     *   path="/category",
     *   summary="Add item category",
     *   tags={"category"},
     *   operationId="addCategory",
     *   produces={"application/json"},
     *   @SWG\Parameter(
     *     name="body",
     *     in="body",
     *     description="Item category. All fields except category_id and dflt_no_sale are required",
     *     required=true,
     *     @SWG\Schema(ref="#/definitions/Category"),
     *   ),
     *   @SWG\Response(
     *     response=201,
     *     description="The category as stored, including its new category_id. Every column is also repeated under its numeric column index",
     *     @SWG\Schema(ref="#/definitions/Category")
     *   ),
     *   @SWG\Response(response=412, description="A required field is missing"),
     *   deprecated=false
     * )
     */
    public function post($rest)
    {
        $req = $rest->request();
        $info = $req->post();

        // Validate Required Fields
        if (!isset($info['description'])) {
            api_error(412, 'Description is required');
        }
        if (!isset($info['dflt_tax_type'])) {
            api_error(412, 'Tax Type is required');
        }
        if (!isset($info['dflt_units'])) {
            api_error(412, 'Units is required');
        }
        if (!isset($info['dflt_mb_flag'])) {
            api_error(412, 'MB Flag is required');
        }
        if (!isset($info['dflt_sales_act'])) {
            api_error(412, 'Sales Account is required');
        }
        if (!isset($info['dflt_cogs_act'])) {
            api_error(412, 'Cogs Account is required');
        }
        if (!isset($info['dflt_inventory_act'])) {
            api_error(412, 'Inventory Account is required');
        }
        if (!isset($info['dflt_adjustment_act'])) {
            api_error(412, 'Adjustment Account is required');
        }
        if (!isset($info['dflt_wip_act'])) {
            api_error(412, 'WIP Account is required');
        }

        /*
        $description, $tax_type_id, $sales_account,
        $cogs_account, $inventory_account, $adjustment_account, $wip_account,
        $units, $mb_flag, $dim1, $dim2, $no_sale
        */
        add_item_category(
            $info['description'],
            $info['dflt_tax_type'],
            $info['dflt_sales_act'],
            $info['dflt_cogs_act'],
            $info['dflt_inventory_act'],
            $info['dflt_adjustment_act'],
            $info['dflt_wip_act'],
            $info['dflt_units'],
            $info['dflt_mb_flag'],
            0, // dimension 1
            0, // dimension2
            0, // no sale
            0  // no purchase
        );

        $id = db_insert_id();
        $catego = get_item_category($id);

        if ($catego != null) {
            api_create_response(json_encode($catego));
        } else {
            api_error(500, 'Could Not Save to Database');
        }
    }
    /**
     * @SWG\Put(
     *   path="/category/{id}",
     *   summary="Update item category",
     *   tags={"category"},
     *   operationId="updateCategory",
     *   produces={"application/json"},
     *   @SWG\Parameter(
     *     description="ID of the item category",
     *     in="path",
     *     name="id",
     *     required=true,
     *     type="integer"
     *   ),
     *   @SWG\Parameter(
     *     name="body",
     *     in="body",
     *     description="Item category. All fields except category_id and dflt_no_sale are required",
     *     required=true,
     *     @SWG\Schema(ref="#/definitions/Category"),
     *   ),
     *   @SWG\Response(response=200, description="The text 'Category has been updated'"),
     *   @SWG\Response(response=400, description="No category with that id"),
     *   @SWG\Response(response=412, description="A required field is missing"),
     *   deprecated=false
     * )
     */
    public function put($rest, $id)
    {
        $req = $rest->request();
        $info = $req->post();

        $catego = get_item_category($id);
        if ($catego == null) {
            api_error(400, 'Invalid Category ID');
        }

        // Validate Required Fields
        if (!isset($info['description'])) {
            api_error(412, 'Description is required');
        }
        if (!isset($info['dflt_tax_type'])) {
            api_error(412, 'Tax Type is required');
        }
        if (!isset($info['dflt_units'])) {
            api_error(412, 'Units is required');
        }
        if (!isset($info['dflt_mb_flag'])) {
            api_error(412, 'MB Flag is required');
        }
        if (!isset($info['dflt_sales_act'])) {
            api_error(412, 'Sales Account is required');
        }
        if (!isset($info['dflt_cogs_act'])) {
            api_error(412, 'Cogs Account is required');
        }
        if (!isset($info['dflt_inventory_act'])) {
            api_error(412, 'Inventory Account is required');
        }
        if (!isset($info['dflt_adjustment_act'])) {
            api_error(412, 'Adjustment Account is required');
        }
        if (!isset($info['dflt_wip_act'])) {
            api_error(412, 'Assembly Account is required');
        }

        /*
        $id, $description, $tax_type_id,
        $sales_account, $cogs_account, $inventory_account, $adjustment_account,
        $wip_account, $units, $mb_flag, $dim1, $dim2, $no_sale
        */
        update_item_category(
            $id,
            $info['description'],
            $info['dflt_tax_type'],
            $info['dflt_sales_act'],
            $info['dflt_cogs_act'],
            $info['dflt_inventory_act'],
            $info['dflt_adjustment_act'],
            $info['dflt_wip_act'],
            $info['dflt_units'],
            $info['dflt_mb_flag'],
            0, // dimension 1
            0, // dimension2
            0, // no sale
            0  // no purchase
        );

        api_success_response("Category has been updated");
    }
    /**
     * @SWG\Delete(
     *   path="/category/{id}",
     *   summary="Delete item category",
     *   tags={"category"},
     *   operationId="deleteCategory",
     *   produces={"application/json"},
     *   @SWG\Parameter(
     *     description="ID of the item category",
     *     in="path",
     *     name="id",
     *     required=true,
     *     type="integer"
     *   ),
     *   @SWG\Response(response=200, description="The text 'Category has been deleted'"),
     *   @SWG\Response(response=400, description="No category with that id"),
     *   deprecated=false
     * )
     */
    public function delete($rest, $id)
    {
        $req = $rest->request();
        $info = $req->post();

        $catego = get_item_category($id);
        if ($catego == null) {
            api_error(400, 'Invalid Category ID');
        }

        delete_item_category($id);

        $catego = get_item_category($id);

        if ($catego != null) {
            api_error(500, 'Could Not Delete from Database: ');
        } else {
            api_success_response("Category has been deleted");
        }
    }

    private function category_all($from = null)
    {
        $sql = "SELECT c.*, t.name as tax_name FROM "
            . TB_PREF . "stock_category c, "
            . TB_PREF . "item_tax_types t WHERE c.dflt_tax_type=t.id";
        if ($from !== null) {
            $sql .= " LIMIT " . $from . ", " . RESULTS_PER_PAGE;
        }

        $query = db_query($sql, "error");

        $info = array();

        while ($data = db_fetch($query, "error")) {
            $info[] = array(
                'category_id' => $data['category_id'],
                'description' => $data['description'],
                'dflt_tax_type' => $data['dflt_tax_type'],
                'dflt_units' => $data['dflt_units'],
                'dflt_mb_flag' => $data['dflt_mb_flag'],
                'dflt_sales_act' => $data['dflt_sales_act'],
                'dflt_cogs_act' => $data['dflt_cogs_act'],
                'dflt_inventory_act' => $data['dflt_inventory_act'],
                'dflt_adjustment_act' => $data['dflt_adjustment_act'],
                'dflt_wip_act' => $data['dflt_wip_act'],
                'dflt_no_sale' => $data['dflt_no_sale']
            );
        }

        api_success_response(json_encode($info));
    }
}
