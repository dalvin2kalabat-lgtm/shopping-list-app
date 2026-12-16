
import { useEffect, useState } from 'react'
import './App.css'

const API_URL = '/api/stores'

function App() {
  const [stores, setStores] = useState([])
  const [selectedStore, setSelectedStore] = useState(null)
  const [items, setItems] = useState([])
  const [newStore, setNewStore] = useState('')
  const [newItem, setNewItem] = useState('')
  const [quantity, setQuantity] = useState(1)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')

  async function request(url, options = {}) {
    const response = await fetch(url, {
      ...options,
      headers: {
        'Content-Type': 'application/json',
        ...options.headers,
      },
    })

    const data = await response.json()

    if (!response.ok) {
      throw new Error(data.error || 'Something went wrong')
    }

    return data
  }

  async function loadStores() {
    try {
      setLoading(true)
      setError('')
      const data = await request(API_URL)
      setStores(data)

      if (selectedStore) {
        const stillExists = data.some(
          (store) => store.id === selectedStore.id
        )
        if (!stillExists) {
          setSelectedStore(null)
          setItems([])
        }
      }
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  async function loadItems(store) {
    try {
      setSelectedStore(store)
      setError('')
      const data = await request(`${API_URL}/${store.id}/items`)
      setItems(data)
    } catch (err) {
      setError(err.message)
    }
  }

  async function addStore(e) {
    e.preventDefault()
    if (!newStore.trim()) return

    try {
      await request(API_URL, {
        method: 'POST',
        body: JSON.stringify({ name: newStore.trim() }),
      })
      setNewStore('')
      await loadStores()
    } catch (err) {
      setError(err.message)
    }
  }

  async function deleteStore(id) {
    if (!window.confirm('Delete this store and all its items?')) return

    try {
      await request(`${API_URL}/${id}`, { method: 'DELETE' })
      if (selectedStore?.id === id) {
        setSelectedStore(null)
        setItems([])
      }
      await loadStores()
    } catch (err) {
      setError(err.message)
    }
  }

  async function addItem(e) {
    e.preventDefault()
    if (!newItem.trim() || !selectedStore) return

    try {
      await request(`${API_URL}/${selectedStore.id}/items`, {
        method: 'POST',
        body: JSON.stringify({
          name: newItem.trim(),
          quantity: Number(quantity),
        }),
      })
      setNewItem('')
      setQuantity(1)
      await loadItems(selectedStore)
    } catch (err) {
      setError(err.message)
    }
  }

  async function updateItem(item, changes) {
    try {
      await request(`/api/items/${item.id}`, {
        method: 'PUT',
        body: JSON.stringify({
          name: changes.name ?? item.name,
          quantity: changes.quantity ?? item.quantity,
          checked: changes.checked ?? Boolean(Number(item.checked)),
        }),
      })
      await loadItems(selectedStore)
    } catch (err) {
      setError(err.message)
    }
  }

  async function editItem(item) {
    const name = window.prompt('Edit item name:', item.name)
    if (name === null || !name.trim()) return

    const amount = window.prompt('Edit quantity:', item.quantity)
    if (amount === null) return

    const parsedAmount = Number(amount)
    if (!Number.isInteger(parsedAmount) || parsedAmount < 1) {
      setError('Quantity must be a positive whole number')
      return
    }

    await updateItem(item, {
      name: name.trim(),
      quantity: parsedAmount,
    })
  }

  async function deleteItem(id) {
    try {
      await request(`/api/items/${id}`, { method: 'DELETE' })
      await loadItems(selectedStore)
    } catch (err) {
      setError(err.message)
    }
  }

  useEffect(() => {
    loadStores()
  }, [])

  return (
    <main className="app">
      <header className="hero">
        <span className="eyebrow">YOUR EVERYDAY ORGANIZER</span>
        <h1>My Shopping List</h1>
        <p>Everything you need, organized in one place.</p>
      </header>

      {error && (
        <div className="error" role="alert">
          {error}
          <button onClick={() => setError('')}>Dismiss</button>
        </div>
      )}

      <div className="dashboard">
        <section className="panel stores-panel">
          <div className="section-heading">
            <div>
              <span className="eyebrow">ORGANIZATION</span>
              <h2>Your Stores</h2>
            </div>
            <span className="count">{stores.length}</span>
          </div>

          <form className="store-form" onSubmit={addStore}>
            <input
              value={newStore}
              onChange={(e) => setNewStore(e.target.value)}
              placeholder="Add a store..."
              aria-label="New store name"
              required
            />
            <button type="submit">Add</button>
          </form>

          <div className="store-list">
            {stores.map((store) => (
              <div
                className={`store-row ${
                  selectedStore?.id === store.id ? 'active' : ''
                }`}
                key={store.id}
              >
                <button
                  className="store-select"
                  onClick={() => loadItems(store)}
                >
                  <span className="store-icon">▣</span>
                  <span>{store.name}</span>
                </button>
                <button
                  className="delete-button"
                  onClick={() => deleteStore(store.id)}
                  aria-label={`Delete ${store.name}`}
                  title="Delete store"
                >
                  ×
                </button>
              </div>
            ))}

            {!loading && stores.length === 0 && (
              <p className="empty">No stores yet. Add your first store.</p>
            )}
          </div>
        </section>

        <section className="panel items-panel">
          <div className="section-heading">
            <div>
              <span className="eyebrow">SHOPPING CHECKLIST</span>
              <h2>{selectedStore ? selectedStore.name : 'Your Items'}</h2>
            </div>
            {selectedStore && (
              <span className="count">{items.length}</span>
            )}
          </div>

          {!selectedStore ? (
            <div className="empty-state">
              <span className="empty-icon">▤</span>
              <h3>Select a store</h3>
              <p>Choose a store to view and manage its shopping list.</p>
            </div>
          ) : (
            <>
              <form className="item-form" onSubmit={addItem}>
                <input
                  value={newItem}
                  onChange={(e) => setNewItem(e.target.value)}
                  placeholder="What do you need?"
                  aria-label="New item name"
                  required
                />
                <input
                  type="number"
                  min="1"
                  step="1"
                  value={quantity}
                  onChange={(e) => setQuantity(e.target.value)}
                  aria-label="Item quantity"
                  required
                />
                <button type="submit">Add Item</button>
              </form>

              <div className="items-list">
                {items.map((item) => (
                  <div className="item-row" key={item.id}>
                    <label className="item-check">
                      <input
                        type="checkbox"
                        checked={Boolean(Number(item.checked))}
                        onChange={(e) =>
                          updateItem(item, { checked: e.target.checked })
                        }
                      />
                      <span className="checkmark"></span>
                    </label>

                    <span
                      className={`item-name ${
                        Number(item.checked) ? 'completed' : ''
                      }`}
                    >
                      {item.name}
                    </span>

                    <span className="quantity">
                      Qty: {item.quantity}
                    </span>

                    <button
                      className="edit-button"
                      onClick={() => editItem(item)}
                    >
                      Edit
                    </button>

                    <button
                      className="delete-button"
                      onClick={() => deleteItem(item.id)}
                      aria-label={`Delete ${item.name}`}
                    >
                      ×
                    </button>
                  </div>
                ))}

                {items.length === 0 && (
                  <div className="empty-state">
                    <span className="empty-icon">✓</span>
                    <h3>Your list is empty</h3>
                    <p>Add your first item above.</p>
                  </div>
                )}
              </div>
            </>
          )}
        </section>
      </div>

      <footer>My Shopping List · Stay organized, shop smarter.</footer>
    </main>
  )
}

export default App
