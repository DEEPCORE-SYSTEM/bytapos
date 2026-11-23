<template>
    <div class="container">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="panel panel-default">
                    <div class="panel-heading">Example Component (Vue 3)</div>

                    <div class="panel-body">
                        I'm an example component updated for Vue 3!
                        <br>
                        <small>Vue 3 provides better performance and new features.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { onMounted } from 'vue'

export default {
    name: 'Example',
    setup() {
        onMounted(() => {
            console.log('Vue 3 Component mounted.')
        })
    }
}
</script>
