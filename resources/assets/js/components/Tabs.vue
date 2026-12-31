<template>
  <div class="wcms-tabs">
    <div class="wcms-tabs__list" role="tablist">
      <button
        v-for="(tab, index) in tabs"
        :id="tabId(tab.id)"
        :key="tab.id"
        ref="tabButtons"
        type="button"
        role="tab"
        class="wcms-tabs__tab"
        :class="{ 'wcms-tabs__tab--active': selectedTab === tab.id }"
        :aria-selected="selectedTab === tab.id ? 'true' : 'false'"
        :aria-controls="panelId(tab.id)"
        :tabindex="focusedTab === tab.id ? 0 : -1"
        @click="selectTab(tab.id)"
        @focus="focusedTab = tab.id"
        @keydown="onTabKeydown($event, index)"
      >{{ tab.label }}</button>
    </div>
    <div
      v-for="tab in tabs"
      :id="panelId(tab.id)"
      :key="tab.id"
      v-show="selectedTab === tab.id"
      class="wcms-tabs__panel"
      role="tabpanel"
      :aria-labelledby="tabId(tab.id)"
      :tabindex="selectedTab === tab.id ? 0 : -1"
    ><slot :name="tab.id" /></div>
  </div>
</template>

<script>
  let nextTabsId = 0

  export default {
    name: 'WcmsTabs',
    props: {
      tabs: {
        type: Array,
        required: true
      },
      initialTab: {
        type: String,
        default: ''
      }
    },
    data () {
      const firstTab = this.tabs[0] && this.tabs[0].id
      const selectedTab = this.tabs.some(tab => tab.id === this.initialTab) ? this.initialTab : firstTab

      return {
        instanceId: `wcms-tabs-${++nextTabsId}`,
        selectedTab,
        focusedTab: selectedTab
      }
    },
    methods: {
      tabId (id) {
        return `${this.instanceId}-tab-${id}`
      },
      panelId (id) {
        return `${this.instanceId}-panel-${id}`
      },
      selectTab (id) {
        this.selectedTab = id
        this.focusedTab = id
      },
      onTabKeydown (event, index) {
        let nextIndex

        if (event.key === 'ArrowRight') nextIndex = (index + 1) % this.tabs.length
        if (event.key === 'ArrowLeft') nextIndex = (index - 1 + this.tabs.length) % this.tabs.length
        if (event.key === 'Home') nextIndex = 0
        if (event.key === 'End') nextIndex = this.tabs.length - 1

        if (nextIndex !== undefined) {
          event.preventDefault()
          this.$refs.tabButtons[nextIndex].focus()
        } else if (event.key === 'Enter' || event.key === ' ') {
          event.preventDefault()
          this.selectTab(this.tabs[index].id)
        }
      }
    }
  }
</script>

<style scoped>
  .wcms-tabs__list {
    display: flex;
    overflow-x: auto;
    border-bottom: 1px solid #d8d8d8;
    margin-top: 12px;
    gap: 16px;
  }

  .wcms-tabs__tab {
    flex: none;
    padding: 10px 2px;
    border: 0;
    border-bottom: 2px solid transparent;
    background: transparent;
    color: #6b6b6b;
    cursor: pointer;
    font: inherit;
  }

  .wcms-tabs__tab--active {
    border-bottom-color: currentColor;
    color: #222;
    font-weight: 600;
  }

  .wcms-tabs__tab:focus-visible {
    outline: 2px solid currentColor;
    outline-offset: -2px;
  }

  .wcms-tabs__panel {
    padding-bottom: 16px;
  }

  .wcms-tabs__panel ::v-deep .wcms-spacing-settings {
    display: grid;
    gap: 16px;
  }

  .wcms-tabs__panel ::v-deep .wcms-spacing-settings__label {
    margin: 0 0 8px;
    color: #222;
    font: inherit;
    font-weight: 600;
  }

  .wcms-tabs__panel ::v-deep .wcms-spacing-settings__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px 16px;
  }

  .wcms-tabs__panel ::v-deep .wcms-spacing-settings__grid .input {
    margin-top: 0;
  }

  @media (min-width: 1024px) {
    .wcms-tabs__panel ::v-deep .wcms-spacing-settings__grid {
      grid-template-columns: repeat(4, minmax(0, 1fr));
    }
  }
</style>
