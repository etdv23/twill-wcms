<script>
  import VSelect from '@/components/VSelect.vue'

  export default {
    name: 'A17PostTagSelect',
    extends: VSelect,

    computed: {
      inputValue: {
        get () {
          return (this.value || []).map(option => {
            if (typeof option === 'string') {
              return { name: option }
            }

            return option.value === undefined
              ? { name: option.label }
              : { id: option.value }
          })
        },
        set (tags) {
          this.value = (tags || []).flatMap(tag => {
            if (tag.name !== undefined) {
              return [{ label: tag.name }]
            }

            return this.options.filter(option => option.value === tag.id)
          })
        }
      }
    }
  }
</script>
