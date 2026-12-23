<script setup>
import { downloadWithAuth } from '../../utils/download'
    const router = useRouter();
    const isProductDeleteDialogVisible = ref(false);
    const isImportExcelProductDialogVisible = ref(false);
    const isDeleteAllProductsDialogVisible = ref(false);
    const isDeletingAllProducts = ref(false);
    const currentPage = ref(1);
    const totalPage = ref(0);

    const list_products = ref([]);
    const sucursales = ref([]);
    const warehouses = ref([]);
    const units = ref([]);
    const categories = ref([]);
    const searchQuery = ref(null);
    const product_categorie_id = ref(null);
    const warehouse_stock_id = ref(null);
    const unit_stock_id = ref(null);
    const sucursale_price_id = ref(null);
    const disponibilidad = ref(null);
    const is_gift = ref(null);
    const product_selected_delete = ref(null);

    const list = async() => {
        try {
            let data = {
                search:searchQuery.value,
                product_categorie_id: product_categorie_id.value,
                warehouse_id: warehouse_stock_id.value,
                unit_id: unit_stock_id.value,
                sucursale_id: sucursale_price_id.value,
                disponibilidad: disponibilidad.value,
                is_gift: is_gift.value,
            }
            const resp = await $api("products/index?page="+currentPage.value,{
                method:'POST',
                body: data,
                onResponseError({response}){
                    console.log(response._data.error);
                }
            })
            console.log(resp);
            list_products.value = resp.products.data;
            totalPage.value = resp.total_page;
        } catch (error) {
            console.log(error);
        }
    }

    watch(currentPage,(val) => {
        console.log(val);
        list();
    })

    const reset = () => {
        searchQuery.value = '';
        product_categorie_id.value = null;
        warehouse_stock_id.value = null;
        unit_stock_id.value = null;
        sucursale_price_id.value = null;
        disponibilidad.value = null;
        is_gift.value = null;
        currentPage.value = 1;
        list();
    }

    const config = async() => {
        try {
            const resp = await $api("products/config",{
                method:'GET',
                onResponseError({response}){
                    console.log(response._data.error);
                }
            })
            console.log(resp);
            sucursales.value = resp.sucursales;
            warehouses.value = resp.warehouses;
            units.value = resp.units;
            categories.value = resp.categories;
        } catch (error) {
            console.log(error);
        }
    }

const downloadExcel = () => {
        let QUERY_PARAMS = "";
        if(searchQuery.value){
            QUERY_PARAMS += "&search="+searchQuery.value;
        }
        if(product_categorie_id.value){
            QUERY_PARAMS += "&product_categorie_id="+product_categorie_id.value;
        }
        if(warehouse_stock_id.value){
            QUERY_PARAMS += "&warehouse_id="+warehouse_stock_id.value;
        }
        if(unit_stock_id.value){
            QUERY_PARAMS += "&unit_id="+unit_stock_id.value;
        }
        if(sucursale_price_id.value){
            QUERY_PARAMS += "&sucursale_id="+sucursale_price_id.value;
        }
        if(is_gift.value){
            QUERY_PARAMS += "&is_gift="+is_gift.value;
        }
        if(disponibilidad.value){
            QUERY_PARAMS += "&disponibilidad="+disponibilidad.value;
        }
        downloadWithAuth('products-excel?z=1'+QUERY_PARAMS, 'productos.xlsx', false);
    }

    const importProducts = () => {
        list();
    }

    const deleteAllProducts = async () => {
        isDeletingAllProducts.value = true;
        try {
            await $api("products/destroy-all", {
                method: 'DELETE',
            });
            isDeleteAllProductsDialogVisible.value = false;
            currentPage.value = 1;
            list();
        } catch (error) {
            console.log(error);
        } finally {
            isDeletingAllProducts.value = false;
        }
    }

    const addDeleteProduct = (Product) => {
        console.log(Product);
        let backup = list_products.value;
        list_products.value = [];
        let INDEX = backup.findIndex((product) => product.id == Product.id);
        if(INDEX != -1){
            backup.splice(INDEX,1);
        }
        setTimeout(() => {
            list_products.value = backup;
        }, 50);
    }

    const editItem = (product) => {
        console.log(product);
        router.push({
            name: 'product-edit-id',
            params: {
                id: product.id
            }
        });
    }
    const deleteItem = (item) => {
        isProductDeleteDialogVisible.value = true;
        product_selected_delete.value = item;
    }

    const getTotalStock = item => {
        return (item.warehouses || []).reduce((sum, w) => sum + Number(w.stock || 0), 0);
    }

    const avatarText = value => {
        if (!value)
            return ''

        return value.trim().charAt(0).toUpperCase()
    }

    onMounted(() => {
        list();
        config();
    })

    
    definePage({ meta: { permission: 'list_product', } });
</script>
<template>
    <div>
        <VCard title="🖥️ Productos">
            <VCardText>
                <VRow class="align-center">
                    <VCol
                        cols="12"
                        lg="9"
                    >
                        <VRow dense>
                            <VCol
                                cols="12"
                                sm="6"
                                md="3"
                            >
                                <VTextField
                                    placeholder="Buscar producto"
                                    density="compact"
                                    class="me-3"
                                    v-model="searchQuery"
                                    @keyup.enter="list"
                                />
                            </VCol>
                            <VCol cols="3">
                                <VSelect
                                    placeholder="Seleccionar"
                                    label="Categoria"
                                    :items="categories"
                                    item-title="name"
                                    item-value="id"
                                    v-model="product_categorie_id"
                                >
                                </VSelect>
                            </VCol>
                            <VCol cols="3">
                                <VSelect
                                    :items="warehouses"
                                    item-title="name"
                                    item-value="id"
                                    placeholder="Seleccionar"
                                    v-model="warehouse_stock_id"
                                    label="Almacenes"
                                />
                            </VCol>
                            <VCol cols="3">
                                <VSelect
                                    :items="sucursales"
                                    item-title="name"
                                    item-value="id"
                                    placeholder="Seleccionar"
                                    label="Sucursales"
                                    v-model="sucursale_price_id"
                                />
                            </VCol>
                            <VCol cols="3">
                                <VSelect
                                    placeholder="Seleccionar"
                                    label="Disponibilidad"
                                    :items="[
                                    {
                                        id: 1,
                                        title: 'Vender sin Stock'
                                    },
                                    {
                                        id: 2,
                                        title: 'No Vender sin Stock'
                                    }
                                    ]"
                                    item-title="title"
                                    item-value="id"
                                    v-model="disponibilidad"
                                >
                                </VSelect>
                            </VCol>
                            <VCol
                                cols="12"
                                sm="auto"
                                class="d-flex align-center flex-wrap gap-2"
                            >
                                <VBtn
                                    color="info"
                                    prepend-icon="ri-search-2-line"
                                    @click="list()"
                                >
                                    <VTooltip
                                        activator="parent"
                                        location="top"
                                    >
                                        Buscar
                                    </VTooltip>
                                </VBtn>
                                <VBtn
                                    color="secondary"
                                    prepend-icon="ri-restart-line"
                                    @click="reset()"
                                >
                                    <VTooltip
                                        activator="parent"
                                        location="top"
                                    >
                                        Limpiar filtros
                                    </VTooltip>
                                </VBtn>
                                <VBtn
                                    color="success"
                                    prepend-icon="ri-file-excel-2-line"
                                    @click="downloadExcel()"
                                >
                                    <VTooltip
                                        activator="parent"
                                        location="top"
                                    >
                                        Exportar Productos
                                    </VTooltip>
                                </VBtn>
                                <VBtn
                                    color="success"
                                    variant="tonal"
                                    prepend-icon="ri-file-excel-line"
                                    @click="isImportExcelProductDialogVisible = !isImportExcelProductDialogVisible"
                                >
                                    <VTooltip
                                        activator="parent"
                                        location="top"
                                    >
                                        Importar Productos
                                    </VTooltip>
                                </VBtn>
                                <VBtn
                                    v-if="isPermission('delete_product')"
                                    color="error"
                                    variant="tonal"
                                    prepend-icon="ri-delete-bin-6-line"
                                    @click="isDeleteAllProductsDialogVisible = true"
                                >
                                    <VTooltip
                                        activator="parent"
                                        location="top"
                                    >
                                        Eliminar Todos los Productos
                                    </VTooltip>
                                </VBtn>
                            </VCol>
                        </VRow>
                    </VCol>
                    <VCol
                        cols="12"
                        lg="3"
                        class="d-flex justify-lg-end justify-start"
                    >
                        <VBtn
                            v-if="isPermission('register_product')"
                            color="primary"
                            class="text-no-wrap"
                            @click="router.push({name: 'product-add'})"
                        >
                            Agregar Producto
                            <VIcon
                                end
                                icon="ri-add-line"
                            />
                        </VBtn>
                    </VCol>
                </VRow>
            </VCardText>
            
            <VTable>
               <thead>
                <tr>
                    <th class="text-uppercase">
                        Producto
                    </th>
                    <th class="text-uppercase">
                        SKU
                    </th>
                    <th class="text-uppercase">
                        Categoría
                    </th>
                    <th class="text-uppercase">
                        Stock
                    </th>
                    <th class="text-uppercase">
                        Stock
                    </th>
                    <th class="text-uppercase">
                        Días de garantía
                    </th>
                    <th class="text-uppercase">
                        Estado
                    </th>
                    <th class="text-uppercase">
                        Fecha de registro
                    </th>
                    <th class="text-uppercase text-right">
                        Acciones
                    </th>
                </tr>
               </thead>

              <tbody>
                <tr
                    v-for="item in list_products"
                    :key="item.id"
                >
                    <td>
                        <div class="d-flex align-center py-2">
                            <VAvatar
                                size="38"
                                rounded="lg"
                                :color="item.imagen ? '' : 'primary'"
                                :class="item.imagen ? '' : 'v-avatar-light-bg primary--text'"
                                :variant="!item.imagen ? 'tonal' : undefined"
                            >
                            <VImg
                                v-if="item.imagen"
                                :src="item.imagen"
                                cover
                            />
                            <span
                                v-else
                                class="text-sm font-weight-bold"
                            >{{ avatarText(item.title) }}</span>
                            </VAvatar>
                            <div class="ms-3 font-weight-medium">
                                {{ item.title }}
                            </div>
                        </div>
                    </td>
                    <td class="text-no-wrap">
                        {{ item.sku }}
                    </td>
                    <td>
                        {{ item.product_categorie?.name || '—' }}
                    </td>
                    <td>
                        <VChip
                            v-if="Number(item.disponibilidad) === 2 || getTotalStock(item) > 0"
                            size="small"
                            :color="getTotalStock(item) <= 0 ? 'error' : getTotalStock(item) <= 5 ? 'warning' : 'success'"
                            variant="tonal"
                            class="font-weight-semibold"
                        >
                            {{ getTotalStock(item) }} uds
                        </VChip>
                        <VChip
                            v-else
                            size="small"
                            color="info"
                            variant="tonal"
                            class="font-weight-semibold"
                        >
                            Ilimitado
                        </VChip>
                    </td>
                    <td>
                        <VChip
                            v-if="item.state_stock == 1"
                            color="success"
                            size="small"
                            variant="tonal"
                            class="font-weight-semibold"
                        >
                            Disponible
                        </VChip>
                        <VChip
                            v-else-if="item.state_stock == 2"
                            color="warning"
                            size="small"
                            variant="tonal"
                            class="font-weight-semibold"
                        >
                            Por agotar
                        </VChip>
                        <VChip
                            v-else
                            color="error"
                            size="small"
                            variant="tonal"
                            class="font-weight-semibold"
                        >
                            Agotado
                        </VChip>
                    </td>
                    <td class="text-no-wrap">
                        {{ item.warranty_day }} días
                    </td>
                    <td>
                        <VChip
                            :color="item.state == 1 ? 'success' : 'error'"
                            size="small"
                            variant="tonal"
                        >
                            {{ item.state == 1 ? 'Activo' : 'Inactivo' }}
                        </VChip>
                    </td>
                    <td class="text-no-wrap text-caption">
                        {{ item.created_at }}
                    </td>
                    <td class="text-right text-no-wrap">
                        <div class="d-inline-flex gap-1">
                            <IconBtn
                                size="small"
                                title="Editar"
                                @click="editItem(item)"
                                v-if="isPermission('edit_product')"
                            >
                                <VIcon icon="ri-pencil-line" />
                            </IconBtn>
                            <IconBtn
                                size="small"
                                color="error"
                                title="Eliminar"
                                @click="deleteItem(item)"
                                v-if="isPermission('delete_product')"
                            >
                                <VIcon icon="ri-delete-bin-line" />
                            </IconBtn>
                        </div>
                    </td>
                </tr>
               </tbody>
            </VTable>
            <div
                v-if="totalPage > 0"
                class="d-flex align-center justify-space-between flex-wrap gap-3 pa-4"
            >
                <span class="text-caption text-medium-emphasis">
                    Página {{ currentPage }} de {{ totalPage }}
                </span>
                <VPagination
                    v-model="currentPage"
                    :length="totalPage"
                    :total-visible="5"
                    density="comfortable"
                />
            </div>
        </VCard>
        <ImportExcelProduct v-model:isDialogVisible="isImportExcelProductDialogVisible" @importExcelProduct="importProducts()"></ImportExcelProduct>
        <VDialog
            v-model="isDeleteAllProductsDialogVisible"
            max-width="460"
        >
            <VCard class="pa-4">
                <VCardTitle class="text-h6">
                    Eliminar todos los productos
                </VCardTitle>
                <VCardText>
                    Esta acción eliminará todos los productos registrados en el sistema junto con su stock y precios asociados. ¿Deseas continuar?
                </VCardText>
                <VCardActions class="justify-end gap-2">
                    <VBtn
                        variant="tonal"
                        color="secondary"
                        :disabled="isDeletingAllProducts"
                        @click="isDeleteAllProductsDialogVisible = false"
                    >
                        Cancelar
                    </VBtn>
                    <VBtn
                        color="error"
                        :loading="isDeletingAllProducts"
                        @click="deleteAllProducts"
                    >
                        Sí, eliminar todos
                    </VBtn>
                </VCardActions>
            </VCard>
        </VDialog>
        <ProductDeleteDialog v-if="product_selected_delete && isProductDeleteDialogVisible" v-model:isDialogVisible="isProductDeleteDialogVisible" :productSelected="product_selected_delete" @deleteProduct="addDeleteProduct"></ProductDeleteDialog>
    </div>
</template>