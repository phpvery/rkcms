<template>
    <div class="default-main ba-table-box">
        <el-alert class="ba-table-alert" v-if="baTable.table.remark" :title="baTable.table.remark" type="info" show-icon />

        <div class="ba-table-generate">
            <el-input-number v-model="gen.count" :min="1" :max="200" />
            <span class="gen-tip">张</span>
            <el-select v-model="gen.type" style="width: 130px">
                <el-option :value="1" label="月卡" />
                <el-option :value="2" label="年卡" />
                <el-option :value="3" label="永久卡" />
            </el-select>
            <el-input-number v-model="gen.days" :min="1" :max="3650" />
            <span class="gen-tip">天有效期</span>
            <el-button type="primary" :loading="gen.loading" @click="onGenerate">批量生成卡密</el-button>
        </div>

        <TableHeader
            :buttons="['refresh', 'edit', 'delete', 'quickSearch', 'columnDisplay']"
            quick-search-placeholder="搜索卡号"
        />

        <Table ref="tableRef" />

        <PopupForm ref="formRef" />
    </div>
</template>

<script setup lang="ts">
import { onMounted, provide, reactive, useTemplateRef } from 'vue'
import PopupForm from './popupForm.vue'
import { baTableApi } from '/@/api/common'
import { defaultOptButtons } from '/@/components/table'
import TableHeader from '/@/components/table/header/index.vue'
import Table from '/@/components/table/index.vue'
import baTableClass from '/@/utils/baTable'

defineOptions({ name: 'dy/card' })

const formRef = useTemplateRef('formRef')
const tableRef = useTemplateRef('tableRef')

const gen = reactive({ count: 10, days: 30, type: 1, loading: false })

const baTable = new baTableClass(new baTableApi('/admin/dy.Card/'), {
    column: [
        { type: 'selection', align: 'center', operator: false },
        { label: 'ID', prop: 'id', align: 'center', width: 70 },
        { label: '卡号', prop: 'card_no', align: 'center', operator: 'LIKE', width: 180 },
        {
            label: '类型',
            prop: 'type',
            align: 'center',
            width: 90,
            render: 'tag',
            custom: { 1: 'primary', 2: 'success', 3: 'warning' } as any,
            replaceValue: { 1: '月卡', 2: '年卡', 3: '永久卡' },
        },
        { label: '天数', prop: 'days', align: 'center', width: 80 },
        {
            label: '状态',
            prop: 'status',
            align: 'center',
            width: 90,
            render: 'tag',
            custom: { 0: 'info', 1: 'success', 2: 'danger' } as any,
            replaceValue: { 0: '未使用', 1: '已使用', 2: '已禁用' },
        },
        { label: '使用人ID', prop: 'used_by', align: 'center', width: 90 },
        {
            label: '使用时间',
            prop: 'used_at',
            align: 'center',
            render: 'datetime',
            width: 160,
        },
        { label: '批次', prop: 'batch_no', align: 'center', width: 160, showOverflowTooltip: true },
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

const onGenerate = () => {
    if (gen.loading) return
    gen.loading = true
    baTable.api
        .postData('generate', { count: gen.count, days: gen.days, type: gen.type })
        .then(() => {
            baTable.getData()
        })
        .finally(() => {
            gen.loading = false
        })
}

provide('baTable', baTable)

onMounted(() => {
    baTable.table.ref = tableRef.value
    baTable.mount()
    baTable.getData()
})
</script>

<style scoped lang="scss">
.ba-table-generate {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 12px;
    padding: 10px 12px;
    background: var(--el-fill-color-lighter);
    border-radius: 6px;
}
.gen-tip {
    color: var(--el-text-color-secondary);
    font-size: 13px;
}
</style>
