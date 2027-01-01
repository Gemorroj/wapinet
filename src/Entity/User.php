<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Intl\Countries;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Security\Core\User\EquatableInterface;
use Symfony\Component\Security\Core\User\LegacyPasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Table]
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\HasLifecycleCallbacks]
class User implements UserInterface, EquatableInterface, LegacyPasswordAuthenticatedUserInterface, \Stringable, \JsonSerializable
{
    public const string LIFETIME = '5 minute';
    public const string SEX_MALE = 'm';
    public const string SEX_FEMALE = 'f';

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: 'integer', nullable: false)]
    private ?int $id = null;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => true])]
    private bool $enabled = true;

    #[ORM\Column(type: 'datetime_immutable', nullable: false)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(type: 'string', length: 180, unique: true, nullable: false)]
    #[Assert\Length(min: 3, max: 180)]
    private string $username = '';

    #[ORM\Column(type: 'string', length: 180, unique: true, nullable: false)]
    #[Assert\Email(mode: 'html5')]
    #[Assert\Length(min: 3, max: 180)]
    private string $email = '';

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $salt = null;

    #[ORM\Column(type: 'string', length: 255, nullable: false)]
    private ?string $password = null;
    /**
     * Plain password. Used for model validation. Must not be persisted.
     */
    private ?string $plainPassword = null;

    /**
     * @var string[]|null
     */
    #[ORM\Column(type: 'simple_array', nullable: true)]
    private ?array $roles = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastActivity = null;

    #[ORM\Column(type: 'string', length: 1, nullable: true)]
    #[Assert\Choice(choices: [self::SEX_MALE, self::SEX_FEMALE])]
    private ?string $sex = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $birthday = null;

    #[ORM\Column(type: 'string', length: 5000, nullable: true)]
    #[Assert\Length(max: 5000)]
    private ?string $info = null;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Assert\Timezone]
    private ?string $timezone = null;

    #[ORM\Column(type: 'string', nullable: true)]
    #[Assert\Country]
    private ?string $country = null;

    #[ORM\Column(type: 'string', nullable: true)]
    private ?string $vk = null;

    #[ORM\OneToOne(targetEntity: UserSubscriber::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\JoinColumn(name: 'subscriber_id', referencedColumnName: 'id', unique: true, nullable: true)]
    private ?UserSubscriber $subscriber = null;

    /**
     * @var Collection<UserFriend>
     */
    #[ORM\OneToMany(targetEntity: UserFriend::class, mappedBy: 'user', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => \SortDirection::Descending])]
    private Collection $friends;

    /**
     * @var Collection<UserFriend>
     */
    #[ORM\OneToMany(targetEntity: UserFriend::class, mappedBy: 'friend')]
    #[ORM\OrderBy(['id' => \SortDirection::Descending])]
    private Collection $friended;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->friends = new ArrayCollection();
        $this->friended = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->getUsername();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return Collection<UserFriend>
     */
    public function getFriends(): Collection
    {
        return $this->friends;
    }

    /**
     * @return Collection<UserFriend>
     */
    public function getFriended(): Collection
    {
        return $this->friended;
    }

    public function getVk(): ?string
    {
        return $this->vk;
    }

    public function setVk(?string $vk = null): self
    {
        $this->vk = $vk;

        return $this;
    }

    public function getCountry(): ?string
    {
        return $this->country;
    }

    public function setCountry(?string $country = null): self
    {
        $this->country = $country;

        return $this;
    }

    public function getCountryName(): ?string
    {
        if (null !== $this->getCountry()) {
            return Countries::getName($this->getCountry(), 'ru');
        }

        return null;
    }

    public function getTimezone(): ?string
    {
        return $this->timezone;
    }

    public function setTimezone(?string $timezone = null): self
    {
        $this->timezone = $timezone;

        return $this;
    }

    public function isOnline(?\DateTimeImmutable $now = null): bool
    {
        $lastActivity = $this->getLastActivity();

        $now ??= new \DateTimeImmutable();

        return $lastActivity && ($lastActivity > $now->modify('-'.self::LIFETIME));
    }

    public function setSubscriber(?UserSubscriber $subscriber): self
    {
        $this->subscriber = $subscriber;

        return $this;
    }

    public function getSubscriber(): ?UserSubscriber
    {
        return $this->subscriber;
    }

    public function getInfo(): ?string
    {
        return $this->info;
    }

    public function setInfo(?string $info): self
    {
        $this->info = $info;

        return $this;
    }

    public function setBirthday(?\DateTimeImmutable $birthday = null): self
    {
        $this->birthday = $birthday;

        return $this;
    }

    public function getBirthday(): ?\DateTimeImmutable
    {
        return $this->birthday;
    }

    public function setSex(?string $sex): self
    {
        if (null !== $sex && self::SEX_MALE !== $sex && self::SEX_FEMALE !== $sex) {
            throw new \InvalidArgumentException('Invalid gender');
        }

        $this->sex = $sex;

        return $this;
    }

    public function getSex(): ?string
    {
        return $this->sex;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): self
    {
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function setLastActivity(?\DateTimeImmutable $lastActivity): self
    {
        $this->lastActivity = $lastActivity;

        return $this;
    }

    public function getLastActivity(): ?\DateTimeImmutable
    {
        return $this->lastActivity;
    }

    public function isMale(): bool
    {
        return self::SEX_MALE === $this->getSex();
    }

    public function isFemale(): bool
    {
        return self::SEX_FEMALE === $this->getSex();
    }

    /**
     * @see UserInterface
     *
     * @return string[]
     */
    public function getRoles(): array
    {
        $roles = $this->roles ?? [];
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return \array_unique($roles);
    }

    public function isAdmin(): bool
    {
        return \in_array('ROLE_ADMIN', $this->getRoles(), true);
    }

    public function setAdmin(bool $admin): self
    {
        $this->roles = $admin ? ['ROLE_ADMIN'] : null;

        return $this;
    }

    /**
     * @param string[]|null $roles
     */
    public function setRoles(?array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): self
    {
        $this->plainPassword = $plainPassword;

        return $this;
    }

    public function setSalt(?string $salt): self
    {
        $this->salt = $salt;

        return $this;
    }

    public function getSalt(): ?string
    {
        return $this->salt;
    }

    public function setUsername(string $username): self
    {
        $this->username = $username;

        return $this;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getUserIdentifier(): string
    {
        return $this->username;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): self
    {
        $this->enabled = $enabled;

        return $this;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        $this->plainPassword = null;
    }

    public function isEqualTo(?UserInterface $user): bool
    {
        if (!$user instanceof self) {
            return false;
        }

        if ($this->username !== $user->getUsername()) {
            return false;
        }

        if ($this->email !== $user->getEmail()) {
            return false;
        }

        if ($this->password !== $user->getPassword()) {
            return false;
        }

        if ($this->salt !== $user->getSalt()) {
            return false;
        }

        return true;
    }

    public function __serialize(): array
    {
        $data = \get_object_vars($this);
        $data['friends'] = new ArrayCollection();
        $data['friended'] = new ArrayCollection();
        $data['subscriber'] = null;
        $data['panel'] = null;

        return $data;
    }

    public function __unserialize(array $data): void
    {
        if (8 === \count($data)) {
            // Original FOSUser
            $this->password = $data[0];
            $this->salt = $data[1];
            $this->username = $data[3];
            $this->enabled = $data[4];
            $this->id = $data[5];
            $this->email = $data[6];

            return;
        }

        foreach ($data as $key => $value) {
            if (\property_exists($this, $key)) {
                if (null === $value && \in_array($key, ['friends', 'friended'], true)) {
                    $value = new ArrayCollection();
                }
                $this->{$key} = $value;
            }
        }
    }

    public function makeEncodedPassword(PasswordHasherFactoryInterface $passwordHasherFactory): void
    {
        $plainPassword = $this->getPlainPassword();
        if (null === $plainPassword || '' === $plainPassword) {
            return;
        }

        $passwordHasher = $passwordHasherFactory->getPasswordHasher($this);
        $hashedPassword = $passwordHasher->hash($plainPassword);

        $this->plainPassword = null;
        $this->salt = null;
        $this->password = $hashedPassword;
    }

    public function jsonSerialize(): array
    {
        $data = \get_object_vars($this);
        $data['plainPassword'] = null;

        return $data;
    }
}
