/*
 * Central API Client
 * Handle asynchronous HTTP requests using Fetch API and async/await
 * Provide reusable GET, POST, PUT, and DELETE methods for the application
 */

export const api = {
  // Send an HTTP request to the PHP backend
  async request(url, options = {}) {
    const config = {
      credentials: "same-origin",
      ...options,
      headers: {
        Accept: "application/json",
        ...options.headers,
      },
    };

    // Automatically convert JavaScript objects into JSON.
    if (
      config.body &&
      typeof config.body !== "string" &&
      !(config.body instanceof FormData)
    ) {
      config.headers["Content-Type"] = "application/json";
      config.body = JSON.stringify(config.body);
    }

    try {
      const response = await fetch(url, config);

      let result;

      try {
        result = await response.json();
      } catch {
        throw new Error("The server returned an invalid response.");
      }

      if (!response.ok) {
        const error = new Error(
          result.message || `Request failed with status ${response.status}.`,
        );

        error.status = response.status;
        throw error;
      }

      return result;
    } catch (error) {
      console.error("API Request Error:", error);
      throw error;
    }
  },

  // GET: Retrieve data
  async get(url) {
    return await this.request(url, {
      method: "GET",
    });
  },

  // POST: Create data
  async post(url, data = {}) {
    return await this.request(url, {
      method: "POST",
      body: data,
    });
  },

  // PUT: Update data
  async put(url, data = {}) {
    return await this.request(url, {
      method: "PUT",
      body: data,
    });
  },

  // DELETE: Remove data
  async delete(url, data = null) {
    return await this.request(url, {
      method: "DELETE",
      ...(data !== null ? { body: data } : {}),
    });
  },
};
