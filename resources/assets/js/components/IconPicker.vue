<template>
  <div class="wcms-icon-picker">
    <input :name="name" type="hidden" :value="value">

    <p :id="labelId" class="wcms-icon-picker__label input__label">
      {{ label }}<span v-if="required" aria-hidden="true"> *</span>
    </p>
    <p v-if="note" :id="noteId" class="wcms-icon-picker__note">{{ note }}</p>

    <div class="wcms-icon-picker__field" :aria-describedby="note ? noteId : null">
      <span
        class="wcms-icon-picker__current"
        :class="{ 'wcms-icon-picker__current--empty': !selectedIcon }"
        aria-hidden="true"
      >
        <span v-if="selectedIcon" class="wcms-icon-picker__preview" v-html="selectedIcon.preview" />
      </span>

      <span class="wcms-icon-picker__summary" aria-live="polite">
        <template v-if="selectedIcon">
          <strong>{{ selectedIcon.label }}</strong>
          <small>{{ selectedIcon.key }}</small>
        </template>
        <template v-else-if="value && selectedLoading">
          <small>Loading {{ value }}…</small>
        </template>
        <template v-else-if="value">
          <strong>Unknown icon</strong>
          <small>{{ value }}</small>
        </template>
        <small v-else>No icon selected</small>
      </span>

      <button
        ref="trigger"
        type="button"
        class="wcms-icon-picker__button"
        :disabled="disabled"
        aria-haspopup="dialog"
        :aria-labelledby="`${labelId} ${triggerId}`"
        :id="triggerId"
        @click="openPicker"
      >{{ value ? 'Change' : 'Choose icon' }}</button>

      <button
        v-if="value"
        type="button"
        class="wcms-icon-picker__button wcms-icon-picker__button--secondary"
        :disabled="disabled"
        :aria-label="`Clear ${label}`"
        @click="clear"
      >Clear</button>
    </div>

    <a17-modal ref="modal" class="wcms-icon-picker__modal" :title="`Choose ${label}`" mode="medium" @close="onModalClose">
      <div class="wcms-icon-picker__dialog">
        <div class="wcms-icon-picker__controls">
          <label :for="searchId" class="wcms-icon-picker__visually-hidden">Search icons</label>
          <input
            :id="searchId"
            ref="search"
            v-model="searchInput"
            type="search"
            class="wcms-icon-picker__search"
            role="combobox"
            aria-autocomplete="list"
            :aria-controls="resultsId"
            :aria-expanded="visibleIcons.length > 0 ? 'true' : 'false'"
            :aria-activedescendant="activeIcon ? optionId(activeIcon.key) : null"
            autocomplete="off"
            placeholder="Search icons"
            @input="queueSearch"
            @keydown="onSearchKeydown"
          >

          <select
            v-if="collections.length > 1"
            v-model="selectedCollection"
            class="wcms-icon-picker__collection"
            aria-label="Filter icons by collection"
          >
            <option value="">All collections</option>
            <option
              v-for="collection in collections"
              :key="collection.value"
              :value="collection.value"
            >{{ collection.label }}</option>
          </select>
        </div>

        <p v-if="catalogLoading" class="wcms-icon-picker__status" role="status">Loading icons…</p>
        <p v-else-if="catalogError" class="wcms-icon-picker__status" role="alert">
          Icons could not be loaded.
          <button type="button" class="wcms-icon-picker__retry" @click="loadCatalog(true)">Try again</button>
        </p>
        <p v-else-if="filteredIcons.length === 0" class="wcms-icon-picker__status" role="status">
          No icons match your search.
        </p>

        <div
          v-show="!catalogLoading && !catalogError && filteredIcons.length > 0"
          :id="resultsId"
          class="wcms-icon-picker__results"
          role="listbox"
          :aria-label="`${label} results`"
        >
          <button
            v-for="(icon, index) in visibleIcons"
            :id="optionId(icon.key)"
            :key="icon.key"
            type="button"
            role="option"
            class="wcms-icon-picker__option"
            :class="{ 'wcms-icon-picker__option--active': index === activeIndex }"
            :aria-selected="icon.key === value ? 'true' : 'false'"
            :tabindex="index === activeIndex ? 0 : -1"
            @click="select(icon)"
            @focus="activeIndex = index"
            @keydown="onOptionKeydown($event, index)"
          >
            <span class="wcms-icon-picker__preview" v-html="icon.preview" />
            <span>{{ icon.label }}</span>
          </button>
        </div>

        <p
          v-if="!catalogLoading && !catalogError && filteredIcons.length > 0"
          class="wcms-icon-picker__count"
          role="status"
        >
          Showing {{ visibleIcons.length }} of {{ filteredIcons.length }} icons
          <button
            v-if="visibleIcons.length < filteredIcons.length"
            type="button"
            class="wcms-icon-picker__retry"
            @click="showMore"
          >Show more</button>
        </p>
      </div>
    </a17-modal>
  </div>
</template>

<script>
  import axios from 'axios'

  import FormStoreMixin from '@/mixins/formStore'

  let nextIconPickerId = 0

  // Shared across every picker on the page so the catalog and saved-key previews load once.
  const catalogRequests = new Map()

  // Rendering thousands of inline SVG options at once makes the picker sluggish.
  const RESULT_PAGE_SIZE = 120
  const iconRequests = new Map()

  const fetchCatalog = (url, force = false) => {
    if (force) catalogRequests.delete(url)

    if (!catalogRequests.has(url)) {
      const request = axios.get(url).then(response => response.data.icons || [])
      request.catch(() => catalogRequests.delete(url))
      catalogRequests.set(url, request)
    }

    return catalogRequests.get(url)
  }

  const fetchIcon = (url, key) => {
    const requestKey = `${url}|${key}`

    if (!iconRequests.has(requestKey)) {
      const request = axios.get(url, { params: { key } }).then(response => response.data.icon || null)
      request.catch(() => iconRequests.delete(requestKey))
      iconRequests.set(requestKey, request)
    }

    return iconRequests.get(requestKey)
  }

  export default {
    name: 'A17IconPicker',
    mixins: [FormStoreMixin],
    props: {
      name: {
        type: String,
        required: true
      },
      label: {
        type: String,
        required: true
      },
      note: {
        type: String,
        default: ''
      },
      catalogUrl: {
        type: String,
        required: true
      },
      required: {
        type: Boolean,
        default: false
      },
      disabled: {
        type: Boolean,
        default: false
      },
      initialValue: {
        type: String,
        default: ''
      }
    },
    data () {
      return {
        activeIndex: 0,
        catalog: [],
        catalogError: false,
        catalogLoaded: false,
        catalogLoading: false,
        instanceId: `wcms-icon-picker-${++nextIconPickerId}`,
        knownIcons: {},
        resultLimit: RESULT_PAGE_SIZE,
        searchInput: '',
        searchQuery: '',
        searchTimer: null,
        selectedCollection: '',
        selectedLoading: false,
        value: this.initialValue
      }
    },
    computed: {
      activeIcon () {
        return this.visibleIcons[this.activeIndex] || null
      },
      searchIndex () {
        return this.catalog.map(icon => ({
          icon,
          name: icon.name.toLocaleLowerCase(),
          text: [icon.name, icon.label, ...icon.searchTerms].join(' ').toLocaleLowerCase()
        }))
      },
      collections () {
        const collections = new Map()
        this.catalog.forEach(icon => collections.set(icon.collection, icon.collectionLabel))

        return Array.from(collections, ([value, label]) => ({ value, label }))
      },
      filteredIcons () {
        const query = this.searchQuery.trim().toLocaleLowerCase()

        const entries = this.searchIndex.filter(({ icon, text }) => {
          if (this.selectedCollection && icon.collection !== this.selectedCollection) return false

          return !query || text.includes(query)
        })

        if (!query) return entries.map(({ icon }) => icon)

        // Exact and prefix name matches first, so Enter picks the icon the editor typed.
        const rank = ({ name }) => {
          if (name === query) return 0
          if (name.startsWith(query)) return 1
          return 2
        }

        return entries
          .map((entry, index) => ({ icon: entry.icon, index, rank: rank(entry) }))
          .sort((first, second) => first.rank - second.rank || first.index - second.index)
          .map(({ icon }) => icon)
      },
      visibleIcons () {
        return this.filteredIcons.slice(0, this.resultLimit)
      },
      labelId () {
        return `${this.instanceId}-label`
      },
      noteId () {
        return `${this.instanceId}-note`
      },
      resultsId () {
        return `${this.instanceId}-results`
      },
      searchId () {
        return `${this.instanceId}-search`
      },
      selectedIcon () {
        return (this.value && this.knownIcons[this.value]) || null
      },
      triggerId () {
        return `${this.instanceId}-trigger`
      }
    },
    watch: {
      filteredIcons () {
        const selectedIndex = this.filteredIcons.findIndex(icon => icon.key === this.value)
        this.resultLimit = Math.max(RESULT_PAGE_SIZE, selectedIndex + 1)
        this.activeIndex = this.searchQuery.trim() ? 0 : Math.max(0, selectedIndex)
      },
      value: {
        immediate: true,
        handler () {
          this.resolveSelectedIcon()
        }
      }
    },
    beforeDestroy () {
      if (this.searchTimer) window.clearTimeout(this.searchTimer)
    },
    methods: {
      clear () {
        this.value = ''
        this.saveIntoStore('')
        this.$nextTick(() => this.$refs.trigger?.focus())
      },
      focusOption (index) {
        if (this.visibleIcons.length === 0) return

        this.activeIndex = (index + this.visibleIcons.length) % this.visibleIcons.length
        // Vue's v-for refs follow creation order; use the option ID after filtering.
        const key = this.visibleIcons[this.activeIndex].key
        this.$nextTick(() => document.getElementById(this.optionId(key))?.focus())
      },
      loadCatalog (force = false) {
        if ((this.catalogLoaded || this.catalogLoading) && !force) return

        this.catalogLoading = true
        this.catalogError = false

        fetchCatalog(this.catalogUrl, force)
          .then(icons => {
            this.catalog = icons
            this.catalogLoaded = true
            icons.forEach(icon => this.$set(this.knownIcons, icon.key, icon))
          })
          .catch(() => {
            this.catalogError = true
          })
          .finally(() => {
            this.catalogLoading = false
          })
      },
      onModalClose () {
        this.$nextTick(() => this.$refs.trigger?.focus())
      },
      onOptionKeydown (event, index) {
        const columns = this.optionColumns()

        if (event.key === 'ArrowRight') {
          event.preventDefault()
          this.focusOption(index + 1)
        } else if (event.key === 'ArrowLeft') {
          event.preventDefault()
          this.focusOption(index - 1)
        } else if (event.key === 'ArrowDown') {
          event.preventDefault()
          this.focusOption(Math.min(index + columns, this.visibleIcons.length - 1))
        } else if (event.key === 'ArrowUp') {
          event.preventDefault()
          if (index < columns) this.$refs.search?.focus()
          else this.focusOption(index - columns)
        } else if (event.key === 'Home') {
          event.preventDefault()
          this.focusOption(0)
        } else if (event.key === 'End') {
          event.preventDefault()
          this.focusOption(this.visibleIcons.length - 1)
        } else if (event.key === 'Enter' || event.key === ' ') {
          event.preventDefault()
          this.select(this.visibleIcons[index])
        }
      },
      onSearchKeydown (event) {
        if (event.key === 'ArrowDown') {
          event.preventDefault()
          this.focusOption(this.activeIndex)
        } else if (event.key === 'Enter') {
          // Enter must not submit the surrounding Twill form.
          event.preventDefault()
          this.searchQuery = this.searchInput
          this.$nextTick(() => this.select(this.activeIcon))
        }
      },
      openPicker () {
        if (this.disabled) return

        this.searchInput = ''
        this.searchQuery = ''
        this.selectedCollection = ''
        this.$refs.modal.open()
        this.loadCatalog()
      },
      optionColumns () {
        const options = Array.from(document.getElementById(this.resultsId)?.querySelectorAll('[role="option"]') || [])
        if (options.length < 2) return 1

        const firstTop = options[0].offsetTop
        const columns = options.findIndex(option => option.offsetTop !== firstTop)

        return columns > 0 ? columns : options.length
      },
      optionId (key) {
        return `${this.instanceId}-option-${key.replace(/[^a-z0-9-]/g, '-')}`
      },
      showMore () {
        const firstNewIndex = this.visibleIcons.length
        this.resultLimit += RESULT_PAGE_SIZE
        this.$nextTick(() => this.focusOption(firstNewIndex))
      },
      queueSearch () {
        if (this.searchTimer) window.clearTimeout(this.searchTimer)
        this.searchTimer = window.setTimeout(() => {
          this.searchQuery = this.searchInput
        }, 150)
      },
      resolveSelectedIcon () {
        const key = this.value

        if (!key || this.knownIcons[key]) return

        this.selectedLoading = true
        fetchIcon(this.catalogUrl, key)
          .then(icon => {
            if (icon) this.$set(this.knownIcons, icon.key, icon)
          })
          .catch(() => {})
          .finally(() => {
            if (this.value === key) this.selectedLoading = false
          })
      },
      select (icon) {
        if (!icon) return

        this.$set(this.knownIcons, icon.key, icon)
        this.value = icon.key
        this.saveIntoStore(icon.key)
        this.$refs.modal.close()
      },
      updateFromStore (newValue) {
        this.value = typeof newValue === 'string' ? newValue : ''
      }
    }
  }
</script>

<style scoped>
  .wcms-icon-picker {
    margin-bottom: 24px;
  }

  .wcms-icon-picker__label {
    color: #000;
    margin: 0 0 10px;
  }

  .wcms-icon-picker__note,
  .wcms-icon-picker__status {
    color: #6b6b6b;
    font-size: 12px;
    margin: 0 0 10px;
  }

  .wcms-icon-picker__count {
    color: #6b6b6b;
    font-size: 12px;
    margin: 12px 0 0;
  }

  .wcms-icon-picker__status {
    font-size: 14px;
    padding: 24px 0;
    text-align: center;
  }

  .wcms-icon-picker__field {
    align-items: center;
    border: 1px solid #d8d8d8;
    display: flex;
    gap: 12px;
    padding: 8px 12px;
  }

  .wcms-icon-picker__current {
    align-items: center;
    display: inline-flex;
    flex: none;
    height: 40px;
    justify-content: center;
    width: 40px;
  }

  .wcms-icon-picker__current--empty {
    border: 1px dashed #b6b6b6;
  }

  .wcms-icon-picker__summary {
    flex: 1;
    min-width: 0;
  }

  .wcms-icon-picker__summary strong,
  .wcms-icon-picker__summary small {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .wcms-icon-picker__summary small {
    color: #6b6b6b;
  }

  .wcms-icon-picker__button,
  .wcms-icon-picker__retry {
    background: #fff;
    border: 1px solid #b6b6b6;
    border-radius: 2px;
    color: #1a1a1a;
    cursor: pointer;
    flex: none;
    font: inherit;
    min-height: 36px;
    padding: 0 14px;
  }

  .wcms-icon-picker__button--secondary {
    border-color: transparent;
    color: #6b6b6b;
  }

  .wcms-icon-picker__button:disabled {
    cursor: not-allowed;
    opacity: .5;
  }

  .wcms-icon-picker__retry {
    margin-left: 8px;
    min-height: 28px;
  }

  .wcms-icon-picker__dialog {
    flex: 1 1 100%;
    min-width: 0;
    padding: 20px 0;
    width: 100%;
  }

  .wcms-icon-picker__controls {
    display: flex;
    gap: 8px;
    margin-bottom: 16px;
  }

  .wcms-icon-picker__search,
  .wcms-icon-picker__collection {
    border: 1px solid #b6b6b6;
    min-height: 42px;
    padding: 8px 10px;
  }

  .wcms-icon-picker__search {
    flex: 1;
  }

  .wcms-icon-picker__results {
    display: grid;
    gap: 8px;
    grid-template-columns: repeat(auto-fill, minmax(112px, 1fr));
    max-height: 60vh;
    overflow: auto;
    padding: 2px;
  }

  .wcms-icon-picker__option {
    align-items: center;
    background: #fff;
    border: 1px solid #d8d8d8;
    color: #222;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    gap: 8px;
    font-size: 12px;
    min-height: 92px;
    padding: 10px;
    text-align: center;
  }

  .wcms-icon-picker__option--active,
  .wcms-icon-picker__option[aria-selected='true'] {
    border-color: #1a1a1a;
  }

  .wcms-icon-picker__option:focus-visible,
  .wcms-icon-picker__button:focus-visible,
  .wcms-icon-picker__retry:focus-visible,
  .wcms-icon-picker__search:focus-visible,
  .wcms-icon-picker__collection:focus-visible {
    outline: 2px solid #1a1a1a;
    outline-offset: 2px;
  }

  .wcms-icon-picker__preview {
    display: inline-flex;
    height: 24px;
    width: 24px;
  }

  .wcms-icon-picker__preview :deep(svg) {
    height: 100%;
    width: 100%;
  }

  .wcms-icon-picker__visually-hidden {
    border: 0;
    clip: rect(0 0 0 0);
    height: 1px;
    margin: -1px;
    overflow: hidden;
    padding: 0;
    position: absolute;
    white-space: nowrap;
    width: 1px;
  }
</style>
