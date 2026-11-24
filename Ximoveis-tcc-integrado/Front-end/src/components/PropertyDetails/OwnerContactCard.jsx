import { UsersIcon, PhoneIcon, WhatsappIcon, MailIcon, ArrowRightIcon } from '../icons/Icons'
import { maskPhone, whatsappNumber } from '../../utils/masks'
import styles from './PropertyDetails.module.css'

/** Como cada tipo de contato extra vira link: ligar, WhatsApp, e-mail ou site. */
function extraContact(contact) {
  switch (contact.type) {
    case 'Phone':
      return { href: `tel:${contact.value}`, Icon: PhoneIcon, text: maskPhone(contact.value) }
    case 'Whatsapp':
      return {
        href: `https://wa.me/${whatsappNumber(contact.value)}`,
        Icon: WhatsappIcon,
        text: maskPhone(contact.value),
        external: true,
      }
    case 'E-mail':
      return { href: `mailto:${contact.value}`, Icon: MailIcon, text: contact.value }
    default:
      return { href: contact.value, Icon: ArrowRightIcon, text: contact.value.replace(/^https?:\/\//, ''), external: true }
  }
}

export default function OwnerContactCard({ price, owner, contacts = [], onAuthRequired }) {
  // A API não devolve telefone e e-mail para visitante anônimo; sem sessão o
  // cartão mostra o nome e convida a entrar, em vez de exibir campos vazios.
  const phoneDigits = owner.phone ? owner.phone.replace(/\D/g, '') : ''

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

        {owner.phone && (
          <>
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
              href={`https://wa.me/${whatsappNumber(phoneDigits)}`}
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
          </>
        )}

        {owner.email && (
          <a className={styles.contactItem} href={`mailto:${owner.email}`}>
            <span className={styles.contactIconWrap}>
              <MailIcon className={styles.contactIcon} />
            </span>
            <div>
              <p className={styles.contactLabel}>E-mail</p>
              <p className={styles.contactValue}>{owner.email}</p>
            </div>
          </a>
        )}
      </div>

      {contacts.length > 0 && (
        <>
          <h3 className={styles.contactTitle}>Outros contatos</h3>
          <div className={styles.contactList}>
            {contacts.map((contact) => {
              const { href, Icon, text, external } = extraContact(contact)

              return (
                <a
                  key={`${contact.type}-${contact.value}`}
                  className={styles.contactItem}
                  href={href}
                  {...(external ? { target: '_blank', rel: 'noopener noreferrer' } : {})}
                >
                  <span className={styles.contactIconWrap}>
                    <Icon className={styles.contactIcon} />
                  </span>
                  <div>
                    <p className={styles.contactLabel}>{contact.name}</p>
                    <p className={styles.contactValue}>{text}</p>
                  </div>
                </a>
              )
            })}
          </div>
        </>
      )}

      {owner.contact_visible === false && (
        <button type="button" className={styles.contactGate} onClick={onAuthRequired}>
          Entrar para ver telefone e e-mail
        </button>
      )}
    </div>
  )
}
