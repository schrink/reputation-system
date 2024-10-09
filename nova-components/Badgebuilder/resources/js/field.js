import IndexField from './components/IndexField'
import DetailField from './components/DetailField'
import FormField from './components/FormField'

Nova.booting((app, store) => {
  app.component('index-badgebuilder', IndexField)
  app.component('detail-badgebuilder', DetailField)
  app.component('form-badgebuilder', FormField)
})
