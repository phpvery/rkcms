<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <TableHeader
            :buttons="['refresh', 'add', 'edit', 'delete', 'quickSearch', 'columnDisplay']"
            quick-search-placeholder="搜索分集标题"
        >
            <el-button v-blur type="success" plain @click="batchRef?.open()">批量添加</el-button>
        </TableHeader>

        <Table ref="tableRef" />

        <BatchForm ref="batchRef" />
        <PopupForm ref="formRef" />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, useTemplateRef } from 'vue'
import PopupForm from './popupForm.vue'
import BatchForm from './batchForm.vue'
import { baTableApi } from '/@/api/common'
import { defaultOptButtons } from '/@/components/table'
import TableHeader from '/@/components/table/header/index.vue'
import Table from '/@/components/table/index.vue'
import baTableClass from '/@/utils/baTable'

defineOptions({ name: 'dy/episode' })

const formRef = useTemplateRef('formRef')
const batchRef = useTemplateRef('batchRef')
const tableRef = useTemplateRef('tableRef')

const baTable = new baTableClass(new baTableApi('/admin/dy.Episode/'), {
    column: [
        { type: 'selection', align: 'center', operator: false },
        { label: 'ID', prop: 'id', align: 'center', width: 70 },
        { label: '所属剧集', prop: 'drama_title', align: 'center' },
        { label: '集数', prop: 'ep_no', align: 'center', width: 80 },
        { label: '标题', prop: 'title', align: 'center', operator: 'LIKE' },
        { label: '播放地址', prop: 'play_url', align: 'center', width: 280, showOverflowTooltip: true },
        {
            label: '免费',
            prop: 'is_free',
            align: 'center',
            width: 90,
            render: 'tag',
            custom: { 0: 'warning', 1: 'success' } as any,
            replaceValue: { 0: 'VIP', 1: '免费' },
        },
        { label: '播放量', prop: 'views', align: 'center', width: 90 },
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
