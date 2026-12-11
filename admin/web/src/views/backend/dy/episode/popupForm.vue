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
                    <el-form-item prop="drama_id" label="所属剧集">
                        <FormItem
                            v-model="baTable.form.items!.drama_id"
                            type="remoteSelect"
                            :input-attr="{
                                field: 'title',
                                pk: 'id',
                                remoteUrl: '/admin/dy.Drama/index',
                                placeholder: '选择剧集',
                                pagination: false,
                            }"
                        />
                    </el-form-item>
                    <el-form-item prop="ep_no" label="第几集">
                        <el-input-number v-model="baTable.form.items!.ep_no" :min="1" :max="9999" />
                    </el-form-item>
                    <el-form-item prop="title" label="分集标题">
                        <el-input v-model="baTable.form.items!.title" placeholder="例如：第 4 集"></el-input>
                    </el-form-item>
                    <el-form-item prop="play_url" label="播放地址">
                        <el-input v-model="baTable.form.items!.play_url" placeholder="例如 demo/demo.mp4 或 OSS 上的 m3u8"></el-input>
                    </el-form-item>
                    <FormItem
                        label="免费观看"
                        v-model="baTable.form.items!.is_free"
                        type="radio"
                        :input-attr="{ border: true, content: { 0: 'VIP 才能看', 1: '免费' } }"
                    />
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
    drama_id: [buildValidatorData({ name: 'required', title: '所属剧集' })],
    ep_no: [buildValidatorData({ name: 'required', title: '第几集' })],
    play_url: [buildValidatorData({ name: 'required', title: '播放地址' })],
})
</script>

<style scoped lang="scss"></style>
