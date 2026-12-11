<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'quickSearch', 'columnDisplay']"
            quick-search-placeholder="搜索标题/副标题"
        />

        <Table ref="tableRef" />

        <PopupForm ref="formRef" />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef } from 'vue'
import PopupForm from './popupForm.vue'
import { baTableApi } from '/@/api/common'
import { defaultOptButtons } from '/@/components/table'
import TableHeader from '/@/components/table/header/index.vue'
import Table from '/@/components/table/index.vue'
import baTableClass from '/@/utils/baTable'

defineOptions({ name: 'dy/drama' })

const formRef = useTemplateRef('formRef')
const tableRef = useTemplateRef('tableRef')

const baTable = new baTableClass(new baTableApi('/admin/dy.Drama/'), {
    column: [
        { type: 'selection', align: 'center', operator: false },
        { label: 'ID', prop: 'id', align: 'center', width: 70 },
        { label: '封面', prop: 'cover', align: 'center', render: 'image', width: 80 },
        { label: '标题', prop: 'title', align: 'center', operator: 'LIKE' },
        { label: '分类', prop: 'category_name', align: 'center' },
        { label: '总集数', prop: 'total_ep', align: 'center', width: 80 },
        {
            label: '类型',
            prop: 'is_vip',
            align: 'center',
            render: 'tag',
            custom: { 0: 'info', 1: 'warning' } as any,
            replaceValue: { 0: '免费', 1: 'VIP' },
        },
        {
            label: '状态',
            prop: 'status',
            align: 'center',
            render: 'tag',
            custom: { 0: 'danger', 1: 'success' } as any,
            replaceValue: { 0: '下架', 1: '上架' },
        },
        {
            label: '更新时间',
            prop: 'updated_at',
            align: 'center',
            render: 'datetime',
            sortable: 'custom',
            operator: 'RANGE',
            width: 160,
        },
        {
            label: '操作',
            align: 'center',
            width: '130',
            render: 'buttons',
            buttons: defaultOptButtons(['edit', 'delete']),
            operator: false,
        },
    ],
    dblClickNotEditColumn: [undefined],
})

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>

<style scoped lang="scss"></style>
