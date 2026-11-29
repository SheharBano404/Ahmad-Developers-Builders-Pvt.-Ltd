import React from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router-dom'
import App from './App'
import { ContentProvider } from './content'
import { CurrencyProvider } from './utils/currency'
import './styles/main.css'
createRoot(document.getElementById('root')).render(
  <React.StrictMode><BrowserRouter><CurrencyProvider><ContentProvider><App /></ContentProvider></CurrencyProvider></BrowserRouter></React.StrictMode>)
