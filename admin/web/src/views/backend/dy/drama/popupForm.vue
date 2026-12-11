<template>
    <el-dialog
        class="ba-operate-dialog"
        top="10vh"
        :close-on-click-modal="false"
        :model-value="['Add', 'Edit'].includes(baTable.form.operate!)"
        @close="baTable.toggleForm"
        :destroy-on-close="true"
    >
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']" v-zoom="'.ba-operate-dialog'">
                {{ baTable.form.operate ? t(baTable.form.operate) : '' }}
            </div>
        </template>
        <el-scrollbar v-loading="baTable.form.loading" class="ba-table-form-scrollbar">
            <div
                class="ba-operate-form"
                :class="'ba-' + baTable.form.operate + '-form'"
                :style="config.layout.shrink ? '' : 'width: calc(100% - ' + baTable.form.labelWidth! / 2 + 'px)'"
            >
                <el-form
                    ref="formRef"
                    @submit.prevent=""
                    @keyup.enter="baTable.onSubmit(formRef)"
                    :model="baTable.form.items"
                    :label-position="config.layout.shrink ? 'top' : 'right'"
                    :label-width="baTable.form.labelWidth + 'px'"
                    :rules="rules"
                >
                    <el-form-item prop="title" label="剧集标题">
                        <el-input v-model="baTable.form.items!.title" placeholder="例如：重返 1998"></el-input>
                    </el-form-item>
                    <el-form-item prop="category_id" label="分类">
                        <FormItem
                            v-model="baTable.form.items!.category_id"
                            type="remoteSelect"
                            :input-attr="{
                                field: 'name',
                                pk: 'id',
                                remoteUrl: '/admin/dy.Category/index',
                                placeholder: '选择分类',
                                pagination: false,
                            }"
                        />
                    </el-form-item>
                    <el-form-item prop="subtitle" label="副标题">
                        <el-input v-model="baTable.form.items!.subtitle" placeholder="一句话简介"></el-input>
                    </el-form-item>
                    <el-form-item prop="cover" label="封面图">
                        <el-input v-model="baTable.form.items!.cover" placeholder="例如 demo/cover-1.webp（相对 public 目录）"></el-input>
                    </el-form-item>
                    <el-form-item prop="intro" label="简介">
                        <el-input v-model="baTable.form.items!.intro" type="textarea" :rows="4"></el-input>
                    </el-form-item>
                    <el-form-item prop="total_ep" label="总集数">
                        <el-input-number v-model="baTable.form.items!.total_ep" :min="0" :max="9999" />
                    </el-form-item>
                    <el-form-item prop="free_ep" label="免费集数">
                        <el-input-number v-model="baTable.form.items!.free_ep" :min="0" :max="99" />
                    </el-form-item>
                    <FormItem
                        label="类型"
                        v-model="baTable.form.items!.is_vip"
                        type="radio"
                        :input-attr="{ border: true, content: { 0: '免费', 1: 'VIP' } }"
                    />
                    <FormItem
                        label="状态"
                        v-model="baTable.form.items!.status"
                        type="radio"
                        :input-attr="{ border: true, content: { 0: '下架', 1: '上架' } }"
                    />
                    <FormItem label="排序" v-model="baTable.form.items!.sort" type="number" :input-attr="{ min: 0 }" />
                </el-form>
            </div>
        </el-scrollbar>
        <template #footer>
            <div :style="'width: calc(100% - ' + baTable.form.labelWidth! / 1.8 + 'px)'">
                <el-button @click="baTable.toggleForm('')">{{ t('Cancel') }}</el-button>
                <el-button v-blur :loading="baTable.form.submitLoading" @click="baTable.onSubmit(formRef)" type="primary">
                    {{ t('Save') }}
                </el-button>
            </div>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { reactive, inject, useTemplateRef } from 'vue'
import { useI18n } from 'vue-i18n'
import type baTableClass from '/@/utils/baTable'
import type { FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import { useConfig } from '/@/stores/config'

const config = useConfig()
const formRef = useTemplateRef('formRef')
const baTable = inject('baTable') as baTableClass
const { t } = useI18n()

const rules: Partial<Record<string, FormItemRule[]>> = reactive({
    title: [buildValidatorData({ name: 'required', title: '剧集标题' })],
    category_id: [buildValidatorData({ name: 'required', title: '分类' })],
})
</script>

<style scoped lang="scss"></style>
