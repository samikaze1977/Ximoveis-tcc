import { UsersIcon, PhoneIcon, WhatsappIcon, MailIcon } from '../icons/Icons'
import styles from './PropertyDetails.module.css'

export default function OwnerContactCard({ price, owner }) {
  const phoneDigits = owner.phone.replace(/\D/g, '')

  return (
    <div className={styles.sectionCard}>
      <div className={styles.priceBlock}>
        <p className={styles.priceLabel}>Valor</p>
        <p className={styles.priceValue}>{price}</p>
      </div>

      <h3 className={styles.contactTitle}>Contato do Proprietário</h3>
      <div className={styles.contactList}>
        <div className={styles.contactItem}>
          <span className={styles.contactIconWrap}>
            <UsersIcon className={styles.contactIcon} />
          </span>
          <div>
            <p className={styles.contactLabel}>Nome</p>
            <p className={styles.contactValue}>{owner.name}</p>
          </div>
        </div>

        <a className={styles.contactItem} href={`tel:${phoneDigits}`}>
          <span className={styles.contactIconWrap}>
            <PhoneIcon className={styles.contactIcon} />
          </span>
          <div>
            <p className={styles.contactLabel}>Telefone</p>
            <p className={styles.contactValue}>{owner.phone}</p>
          </div>
        </a>

        <a
          className={`${styles.contactItem} ${styles.contactItemWhatsapp}`}
          href={`https://wa.me/${phoneDigits}`}
          target="_blank"
          rel="noopener noreferrer"
        >
          <span className={`${styles.contactIconWrap} ${styles.contactIconWrapWhatsapp}`}>
            <WhatsappIcon className={`${styles.contactIcon} ${styles.contactIconWhatsapp}`} />
          </span>
          <div>
            <p className={styles.contactLabel}>WhatsApp</p>
            <p className={styles.contactValue}>{owner.phone}</p>
          </div>
        </a>

        <a className={styles.contactItem} href={`mailto:${owner.email}`}>
          <span className={styles.contactIconWrap}>
            <MailIcon className={styles.contactIcon} />
          </span>
          <div>
            <p className={styles.contactLabel}>E-mail</p>
            <p className={styles.contactValue}>{owner.email}</p>
          </div>
        </a>
      </div>
    </div>
  )
}
