<template>
    <el-dialog v-model="show" class="ba-operate-dialog" top="10vh" :close-on-click-modal="false" :destroy-on-close="true">
        <template #header>
            <div class="title" v-drag="['.ba-operate-dialog', '.el-dialog__header']">批量添加分集</div>
        </template>

        <el-scrollbar v-loading="loading" class="ba-table-form-scrollbar">
            <div class="ba-operate-form">
                <el-form ref="formRef" :model="form" :label-position="'right'" label-width="110px" :rules="rules">
                    <el-form-item prop="drama_id" label="所属剧集">
                        <FormItem
                            v-model="form.drama_id"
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
                    <el-form-item prop="total_ep" label="总集数">
                        <el-input-number v-model="form.total_ep" :min="1" :max="2000" />
                        <div class="tiny">补到第几集为止，例如填 80 即自动补全 1-80 集</div>
                    </el-form-item>
                    <el-form-item prop="start_ep" label="起始集数">
                        <el-input-number v-model="form.start_ep" :min="1" :max="2000" />
                        <div class="tiny">默认从第 1 集开始，已存在的集数会自动跳过</div>
                    </el-form-item>
                    <el-form-item prop="free_count" label="免费集数">
                        <el-input-number v-model="form.free_count" :min="0" :max="2000" />
                        <div class="tiny">前 N 集设为免费，0 表示全部 VIP</div>
                    </el-form-item>
                    <el-form-item prop="play_url" label="播放地址">
                        <el-input
                            v-model="form.play_url"
                            type="textarea"
                            :rows="5"
                            placeholder="留空则使用 demo/demo.mp4；可用 {ep} 占位，例如 https://cdn.com/drama/1/{ep}.m3u8；也可每行一个地址按顺序对应"
                        />
                    </el-form-item>
                </el-form>
            </div>
        </el-scrollbar>

        <template #footer>
            <div>
                <el-button @click="show = false">取消</el-button>
                <el-button v-blur :loading="loading" type="primary" @click="onSubmit">开始添加</el-button>
            </div>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
import { inject, reactive, ref } from 'vue'
import type { FormInstance, FormItemRule } from 'element-plus'
import FormItem from '/@/components/formItem/index.vue'
import { buildValidatorData } from '/@/utils/validate'
import type baTableClass from '/@/utils/baTable'

const baTable = inject('baTable') as baTableClass
const show = ref(false)
const loading = ref(false)
const formRef = ref<FormInstance>()

const form = reactive({
    drama_id: '' as any,
    total_ep: 10,
    start_ep: 1,
    free_count: 0,
    play_url: '',
})

const rules: Partial<Record<string, FormItemRule[]>> = {
    drama_id: [buildValidatorData({ name: 'required', title: '所属剧集' })],
    total_ep: [buildValidatorData({ name: 'required', title: '总集数' })],
}

const onSubmit = async () => {
    if (!formRef.value) return
    await formRef.value.validate()
    loading.value = true
    baTable.api
        .postData('addBatch', { ...form })
        .then(() => {
            show.value = false
            baTable.getData()
        })
        .finally(() => {
            loading.value = false
        })
}

const open = () => {
    form.drama_id = ''
    form.total_ep = 10
    form.start_ep = 1
    form.free_count = 0
    form.play_url = ''
    show.value = true
}

defineExpose({ open })
</script>

<style scoped lang="scss"></style>