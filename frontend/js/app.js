'use strict'

import { Dataset } from './class/Dataset.js'
import { Settings } from './class/Settings.js'
import { Plot } from './class/Plot.js'
import { TableFilter } from './class/Filter/TableFilter.js'
import { ChartFilter } from './class/Filter/ChartFilter.js'
import { FilterAddDialog } from './class/Dialog/FilterAddDialog.js'
import { FilterOptionsDialog } from './class/Dialog/FilterOptionsDialog.js'
import { Display } from './class/Display.js'
import { Pagination } from './class/Pagination.js'
import { Helper } from './class/Helper.js'
import { CreateTable } from './class/CreateTable.js'
import { Log } from './class/Log.js'

let table = {}
let chart = {}

/** @type Display */
let display = new Display()

/** @type Plot */
let plot = new Plot()

/**
 * Fetch data
 * @param {string} hash Data version hash
 * @returns {Promise<Response>}
 */
function fetchData (hash = '') {
  let options = {}

  if (hash !== '') {
    options = {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `hash=${hash}`
    }
  }

  return fetch('data.php', options)
}

/**
 * Order table data by date or ip count
 * @param {array} data
 */
function orderTableData (data) {
  if (document.getElementById('data-order-by').disabled === true) {
    return data
  }

  let orderBy = document.getElementById('data-order-by').value
  if (document.getElementById('data-order-by').value === 'ips') {
    orderBy = 'ipCount'
  }

  data.sort(function (a, b) {
    if (orderBy === 'date') {
      return new Date(b.date) - new Date(a.date)
    }

    return b[orderBy] - a[orderBy]
  })

  return data
}

/**
 * Display data
 * @param {array<int, object[]>} data Data returned by `table.filter.getData()`
 * @param {int} pageNumber Table page number
 */
function displayData (data, pageNumber = 0) {
  const pagination = new Pagination(orderTableData(data))
  pagination.setPage(pageNumber)

  const htmlTable = new CreateTable(
    pagination.getData(),
    Helper.getTableType(),
    table.filter
  )

  htmlTable.display()
  pagination.setButtons()
}

/**
 * On view button click
 * @param {string} viewType Table type 
 * @param {string} filterType Filter type
 * @param {string} filterValue Filter value
 */
function onViewBtnClick (viewType, filterType, filterValue) {
  table.filter.reset()
  Helper.setTableType(viewType)

  table.dialog.filterOptions.enableBtn()
  document.getElementById('data-order-by').disabled = true
  document.getElementById('data-order-by').options[0].selected = true

  if (table.filter.hasFilter(filterType, filterValue) === false) {
    table.filter.add(filterType, 'include', filterValue)
    table.dialog.filterAdd.enableBtn()

    displayData(table.filter.getData(viewType))
  }

  if (Settings.isChartEnabled() === true && filterType !== 'date' && chart.filter.hasFilter(filterType, filterValue) === false) {
    chart.filter.reset()
    Helper.setChartType('last30days')

    chart.filter.add(filterType, 'include', filterValue)

    plot.newChart(chart.filter.getData(Helper.getChartType()))
  }
}

function onRemoveFilterBtnClick (event) {
  const viewGroup = event.target.getAttribute('data-view-group')

  if (viewGroup === 'chart') {
    chart.filter.remove(event.target.getAttribute('data-filter-id'))

    plot.newChart(chart.filter.getData(Helper.getChartType()))
  }

  if (viewGroup === 'table') {
    table.filter.remove(event.target.getAttribute('data-filter-id'))

    displayData(table.filter.getData(Helper.getTableType()))
  }
}

/**
 * Click event handler
 * @param {Event} event
 */
function clickHandler (event) {
  switch (event.target.id || event.target.className) {
    case 'table-filter-add-dialog-open':
      table.dialog.filterAdd.setup(table.filter)
      table.dialog.filterAdd.open()
      break
    case 'chart-filter-add-dialog-open':
      chart.dialog.filterAdd.setup(chart.filter)
      chart.dialog.filterAdd.open()
      break
    case 'chart-filter-options-dialog-open':
      chart.dialog.filterOptions.setup(chart.filter)
      chart.dialog.filterOptions.open()
      break
    case 'table-filter-options-dialog-open':
      table.dialog.filterOptions.setup(table.filter)
      table.dialog.filterOptions.open()
      break
    case 'dialog-filters-reverse':
      if (event.target.getAttribute('data-view-group') === 'chart') {
        chart.dialog.filterOptions.close()
        chart.filter.reverse()
        plot.newChart(chart.filter.getData(Helper.getChartType()))
      }

      if (event.target.getAttribute('data-view-group') === 'table') {
        table.dialog.filterOptions.close()
        table.filter.reverse()
        displayData(table.filter.getData(Helper.getTableType()))
      }
      break
    case 'dialog-filters-remove':
      if (event.target.getAttribute('data-view-group') === 'chart') {
        chart.dialog.filterOptions.close()
        chart.filter.reset()
        plot.newChart(chart.filter.getData(Helper.getChartType()))
      }

      if (event.target.getAttribute('data-view-group') === 'table') {
        table.dialog.filterOptions.close()
        table.filter.reset()
        displayData(table.filter.getData(Helper.getTableType()))
      }
      break
    case 'dialog-filter-apply':
      if (event.target.getAttribute('data-view-group') === 'chart') {
        chart.dialog.filterAdd.close()
        chart.filter.add(
          document.getElementById('chart-filter-type').value,
          document.getElementById('chart-filter-action').value,
          document.getElementById('chart-filter-value').value
        )

        plot.newChart(chart.filter.getData(Helper.getChartType()))
      }

      if (event.target.getAttribute('data-view-group') === 'table') {
        table.dialog.filterAdd.close()
        table.filter.add(
          document.getElementById('table-filter-type').value,
          document.getElementById('table-filter-action').value,
          document.getElementById('table-filter-value').value
        )

        displayData(table.filter.getData(Helper.getTableType()))
      }
      break
    case 'dialog-close':
      if (event.target.getAttribute('data-close-dialog') === 'chart-filter-add') {
        chart.dialog.filterAdd.close()
      }

      if (event.target.getAttribute('data-close-dialog') === 'table-filter-add') {
        table.dialog.filterAdd.close()
      }

      if (event.target.getAttribute('data-close-dialog') === 'chart-filter-options') {
        chart.dialog.filterOptions.close()
      }

      if (event.target.getAttribute('data-close-dialog') === 'table-filter-options') {
        table.dialog.filterOptions.close()
      }
      break
    case 'filter-remove':
      onRemoveFilterBtnClick(event)
      break
    case 'row-filter':
      table.dialog.filterAdd.close()
      table.filter.add(
        event.target.getAttribute('data-type'),
        'include',
        event.target.getAttribute('data-value')
      )

      displayData(table.filter.getData(Helper.getTableType()))
      break
    case 'load-first-page':
    case 'load-prev-page':
    case 'load-next-page':
    case 'load-last-page':
      displayData(table.filter.getData(Helper.getTableType()), Number(event.target.getAttribute('data-page')))
      break
    case 'view-button':
      onViewBtnClick(
        event.target.getAttribute('data-view-type'),
        event.target.getAttribute('data-filter-type'),
        event.target.getAttribute('data-filter-value')
      )
  }
}

/**
 * Change event handler
 * @param {Event} event
 */
function changeHandler (event) {
  switch (event.target.id || event.target.className) {
    case 'chart-type':
      plot.newChart(chart.filter.getData(event.target.value))
      break
    case 'table-type':
      table.dialog.filterAdd.close()

      // Disable/enable order by select
      if (event.target.value === 'address' || event.target.value === 'recentBans') {
        document.getElementById('data-order-by').disabled = true
      } else {
        document.getElementById('data-order-by').disabled = false
      }

      // Disable/enable order by date option
      if (event.target.value === 'date') {
        document.getElementById('data-order-by').options[2].hidden = false
        document.getElementById('data-order-by').options[2].disabled = false
        document.getElementById('data-order-by').options[2].selected = true
      } else {
        document.getElementById('data-order-by').options[2].hidden = true
        document.getElementById('data-order-by').options[2].disabled = true
        document.getElementById('data-order-by').options[0].selected = true
      }

      if (event.target.value === 'address' || event.target.value === 'recentBans' || event.target.value === 'subnet') {
        table.dialog.filterAdd.enableBtn()
        table.dialog.filterOptions.enableBtn()

        if (event.target.value === 'address') {
          table.filter.removeAllExcept(['version', 'subnet', 'network', 'country', 'continent'])
        }

        if (event.target.value === 'subnet') {
          table.filter.removeAllExcept(['version', 'subnet', 'network', 'country'])
        }
      } else {
        table.dialog.filterAdd.disableBtn()
        table.dialog.filterOptions.disableBtn()
        table.filter.reset()
      }

      displayData(table.filter.getData(event.target.value))
      break
    case 'data-order-by':
      displayData(table.filter.getData(Helper.getTableType()))
      break
    case 'table-filter-type':
      table.dialog.filterAdd.setFilterValues(event.target.value, table.filter)
      break
    case 'chart-filter-type':
      chart.dialog.filterAdd.setFilterValues(event.target.value, chart.filter)
      break
    case 'page-number':
      displayData(table.filter.getData(Helper.getTableType()), Number(event.target.value))
      break
    case 'page-size':
      displayData(table.filter.getData(Helper.getTableType()))
      break
  }
}

/**
 * Update dashboard with new data
 * @param {object} data 
 */
function updateDashboard (response) {
  document.getElementById('updating').classList.remove('hide')

  Dataset.init(response.dataset)
  Settings.init(response.settings)
  Log.init(response.log)

  display.render()

  if (Settings.isChartEnabled() === true) {
    plot.newChart(chart.filter.getData(Helper.getChartType()))

    document.getElementById('chart').classList.remove('hide')
  } else {
    document.getElementById('chart').classList.add('hide')
  }

  Helper.createMostBannedButtons()
  displayData(table.filter.getData(Helper.getTableType()))
}

/**
 * Check for an update
 */
function checkForUpdate () {
  fetchData(Dataset.getHash())
    .then(response => {
      if (response.status !== 200) {
        throw new Error(`Failed to fetch data (${response.status} ${response.statusText})`)
      }

      return response.json()
    }).then(response => {
      if (response.error === true) {
        throw new Error(response.message)
      }

      if (response.hasUpdates === true) {
        updateDashboard(response)

        setTimeout(() => {
          document.getElementById('updating').classList.add('hide')
        }, 1500)
      }

      document.getElementById('content').classList.remove('hide')
      document.getElementById('error').classList.add('hide')
    }).catch(error => {
      document.getElementById('updating').classList.add('hide')

      Helper.errorMessage('Checking for updates failed. Trying again in 1 minute.')
      console.log(error)
    })
}

document.getElementById('loading').classList.remove('hide')
document.getElementById('table-type').options[0].selected = true
document.getElementById('chart-type').options[0].selected = true

fetchData()
  .then(response => {
    if (response.status !== 200) {
      throw new Error(`Failed to fetch data (${response.status} ${response.statusText})`)
    }

    return response.json()
  }).then(response => {
    Settings.init(response.settings)
    Log.init(response.log)

    if (response.error === true) {
      throw new Error(response.message)
    }

    Dataset.init(response.dataset)

    table = {
      filter: new TableFilter(),
      dialog: {
        filterAdd: new FilterAddDialog('table'),
        filterOptions: new FilterOptionsDialog('table')
      }
    }

    chart = {
      filter: new ChartFilter(),
      dialog: {
        filterAdd: new FilterAddDialog('chart'),
        filterOptions: new FilterOptionsDialog('chart')
      }
    }

    display.render()

    document.getElementById('loading').classList.add('hide')
    document.getElementById('content').classList.remove('hide')
    document.getElementById('page-size').value = Settings.getDefaultPageSize()

  if (Settings.isChartEnabled() === true) {
      plot.newChart(chart.filter.getData(Settings.getDefaultChart()))

      document.getElementById('chart').classList.remove('hide')
    }

    if (Settings.isUpdatingEnabled() === true) {
      setInterval(checkForUpdate, 60000)
    }

    Helper.createMostBannedButtons()
    displayData(table.filter.getData('recentBans'))
  }).catch(error => {
    document.getElementById('loading').classList.add('hide')
    Helper.errorMessage(error.message)

    display.renderError()
  })

const body = document.querySelector('body')
body.addEventListener('click', clickHandler)
body.addEventListener('change', changeHandler)
