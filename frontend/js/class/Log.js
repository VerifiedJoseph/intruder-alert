export class Log {
  static #data = []

  /**
   * Initialisation
   * @param {array} data
   */
  static init (data) {
    this.#data = data
  }

  /**
   * Returns log entries as an array
   * @returns {array}
   */
  static getEntries () {
    return this.#data
  }
}
